<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
    if($id>0&&in_array($action,['approve','reject'],true)){
        try{
            if(!app_table_exists('thevani')||!app_table_exists('shonu_kaichila'))throw new RuntimeException('Legacy deposit or wallet table is missing.');
            $conn->begin_transaction();
            $stmt=$conn->prepare('SELECT balakedara,motta,sthiti,dharavahi,mula FROM thevani WHERE shonu=? FOR UPDATE');$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($uid,$amount,$state,$order,$channel);$found=$stmt->fetch();$stmt->close();
            if(!$found)throw new RuntimeException('Deposit request not found.');
            if((int)$state!==0)throw new RuntimeException('This deposit was already processed.');
            $uid=(int)$uid;$amount=(float)$amount;$bonus=['rule_id'=>0,'title'=>'','amount'=>0.0];
            if($action==='approve'){
                $wallet=$conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? FOR UPDATE');$wallet->bind_param('i',$uid);$wallet->execute();$wallet->bind_result($balance);$hasWallet=$wallet->fetch();$wallet->close();
                if(!$hasWallet)throw new RuntimeException('User wallet not found.');
                $bonus=app_channel_bonus((string)$channel,$amount);
                $newBalance=round((float)$balance+$amount+(float)$bonus['amount'],4);
                $update=$conn->prepare('UPDATE shonu_kaichila SET motta=? WHERE balakedara=?');$update->bind_param('di',$newBalance,$uid);if(!$update->execute()||$update->affected_rows!==1){$update->close();throw new RuntimeException('Deposit credit could not be applied.');}$update->close();
                $newState=1;
            }else{$newState=2;}
            $update=$conn->prepare('UPDATE thevani SET sthiti=? WHERE shonu=? AND sthiti=0');$update->bind_param('ii',$newState,$id);$update->execute();if($update->affected_rows!==1)throw new RuntimeException('Deposit state changed before processing.');$update->close();
            $conn->commit();
            $label=$action==='approve'?'approved':'rejected';admin_audit('legacy_deposit_'.$label,'deposit',(string)$id,['user_id'=>$uid,'amount'=>$amount,'order'=>$order,'channel'=>$channel,'bonus'=>(float)$bonus['amount'],'bonus_rule_id'=>(int)$bonus['rule_id']]);$bonusText=(float)$bonus['amount']>0?' Channel bonus ₹'.number_format((float)$bonus['amount'],2).' was added.':'';admin_notify_user($uid,'Deposit '.ucfirst($label),'Your deposit request '.$order.' for ₹'.number_format($amount,2).' was '.$label.'.'.$bonusText,'deposit');admin_flash('success','Deposit '.$label.' successfully.'.$bonusText);
        }catch(Throwable $e){try{$conn->rollback();}catch(Throwable $ignored){}admin_flash('error',$e->getMessage());}
    }
    header('Location: deposits.php?status='.urlencode((string)($_POST['return_status']??'pending')));exit;
}

$status=(string)($_GET['status']??'pending');$map=['pending'=>0,'approved'=>1,'rejected'=>2,'all'=>null];if(!array_key_exists($status,$map))$status='pending';$page=max(1,(int)($_GET['page']??1));$limit=50;$offset=($page-1)*$limit;$rows=[];$total=0;$tableReady=app_table_exists('thevani');
if($tableReady){
    if($map[$status]===null){$count=$conn->query('SELECT COUNT(*) FROM thevani');$result=$conn->query("SELECT t.shonu,t.balakedara,t.motta,t.dharavahi,t.mula,t.ullekha,t.dinankavannuracisi,t.sthiti,s.mobile FROM thevani t LEFT JOIN shonu_subjects s ON s.id=t.balakedara ORDER BY t.shonu DESC LIMIT {$limit} OFFSET {$offset}");}
    else{$state=$map[$status];$stmt=$conn->prepare('SELECT COUNT(*) FROM thevani WHERE sthiti=?');$stmt->bind_param('i',$state);$stmt->execute();$stmt->bind_result($total);$stmt->fetch();$stmt->close();$stmt=$conn->prepare('SELECT t.shonu,t.balakedara,t.motta,t.dharavahi,t.mula,t.ullekha,t.dinankavannuracisi,t.sthiti,s.mobile FROM thevani t LEFT JOIN shonu_subjects s ON s.id=t.balakedara WHERE t.sthiti=? ORDER BY t.shonu DESC LIMIT ? OFFSET ?');$stmt->bind_param('iii',$state,$limit,$offset);$stmt->execute();$result=$stmt->get_result();}
    if(isset($count)&&$count){$r=$count->fetch_row();$total=(int)($r[0]??0);}while(isset($result)&&$result&&($row=$result->fetch_assoc()))$rows[]=$row;if(isset($stmt)&&$stmt instanceof mysqli_stmt)$stmt->close();
}
$pages=max(1,(int)ceil($total/$limit));
admin_page_header('Deposit Manager','deposits');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Deposit requests, approvals and rejections</h2><p>Every approval locks the request and wallet row in one database transaction, preventing duplicate credit.</p></div><div class="card live-mini"><h3><?=ucfirst($status)?></h3><div class="live-stat"><strong><?=number_format($total)?></strong><span>Legacy deposit records</span></div></div></div>
<div class="panel-head"><div><h2>Deposit status</h2><p>Original gateway/channel records remain unchanged.</p></div><div class="actions"><?php foreach(array_keys($map) as $s):?><a class="btn <?=$status===$s?'':'secondary'?>" href="?status=<?=$s?>"><?=ucfirst($s)?></a><?php endforeach;?><a class="btn secondary" href="manual_deposits.php">Manual requests</a></div></div>
<div class="card panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Order / Reference</th><th>Channel</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$tableReady):?><tr><td colspan="8" class="empty">The legacy thevani table is not installed. Import the original database first.</td></tr><?php elseif(!$rows):?><tr><td colspan="8" class="empty">No <?=admin_h($status)?> deposits found.</td></tr><?php endif;?>
<?php foreach($rows as $row):$labels=[0=>'Pending',1=>'Approved',2=>'Rejected'];?><tr><td>#<?=(int)$row['shonu']?></td><td><strong>ID <?=(int)$row['balakedara']?></strong><br><small><?=admin_h($row['mobile']?:'No mobile')?></small></td><td>₹<?=number_format((float)$row['motta'],2)?></td><td><?=admin_h($row['dharavahi']?:'—')?><br><small><?=admin_h($row['ullekha']?:'')?></small></td><td><?=admin_h($row['mula']?:'Manual/UPI')?></td><td><?=admin_h($row['dinankavannuracisi'])?></td><td><span class="pill <?=((int)$row['sthiti']===1?'enabled':((int)$row['sthiti']===2?'danger':'warning'))?>"><?=$labels[(int)$row['sthiti']]??'Unknown'?></span></td><td><?php if((int)$row['sthiti']===0):?><form method="post" class="actions" onsubmit="return confirm('Process this deposit request?')"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$row['shonu']?>"><input type="hidden" name="return_status" value="<?=admin_h($status)?>"><button class="btn good" name="action" value="approve">Approve</button><button class="btn danger" name="action" value="reject">Reject</button></form><?php else:?>Processed<?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div><?php if($pages>1):?><div class="actions" style="justify-content:center;margin-top:15px"><?php if($page>1):?><a class="btn secondary" href="?status=<?=admin_h($status)?>&page=<?=$page-1?>">Previous</a><?php endif;?><span class="pill">Page <?=$page?> / <?=$pages?></span><?php if($page<$pages):?><a class="btn secondary" href="?status=<?=admin_h($status)?>&page=<?=$page+1?>">Next</a><?php endif;?></div><?php endif;?></div>
<?php admin_page_footer(); ?>
