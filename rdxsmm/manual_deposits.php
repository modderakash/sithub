<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    admin_verify_csrf();
    $id=(int)($_POST['request_id']??0);$action=(string)($_POST['action']??'');$note=trim((string)($_POST['note']??''));
    if($id>0 && in_array($action,['approve','reject'],true)){
        $conn->begin_transaction();
        try{
            if((function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note))>255)throw new RuntimeException('Admin note must be 255 characters or fewer.');
            $stmt=$conn->prepare('SELECT * FROM app_deposit_requests WHERE id=? FOR UPDATE');$stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result();$req=$r?$r->fetch_assoc():null;$stmt->close();
            if(!$req) throw new RuntimeException('Deposit request not found.');
            if($req['status']!=='pending') throw new RuntimeException('This request has already been processed.');
            if($action==='approve'){
                $uid=(int)$req['user_id'];$amount=(float)$req['amount'];
                $bonus=app_channel_bonus((string)$req['method_code'],$amount);$bonusAmount=(float)$bonus['amount'];
                $w=$conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? FOR UPDATE');$w->bind_param('i',$uid);$w->execute();$wr=$w->get_result();$wallet=$wr?$wr->fetch_assoc():null;$w->close();
                if(!$wallet) throw new RuntimeException('User wallet not found.');
                $before=(float)$wallet['motta'];$after=round($before+$amount+$bonusAmount,4);
                $u=$conn->prepare('UPDATE shonu_kaichila SET motta=? WHERE balakedara=?');$u->bind_param('di',$after,$uid);if(!$u->execute()||$u->affected_rows!==1){$u->close();throw new RuntimeException('Deposit credit could not be applied.');}$u->close();
                if(app_table_exists('saas_wallet_ledger')){
                    $entryKey='manual-deposit:'.$id;$entryType='manual_deposit';$depositAfter=round($before+$amount,4);
                    $l=$conn->prepare('INSERT IGNORE INTO saas_wallet_ledger(user_id,entry_key,entry_type,amount,balance_before,balance_after,created_at) VALUES (?,?,?,?,?,?,NOW())');$l->bind_param('issddd',$uid,$entryKey,$entryType,$amount,$before,$depositAfter);$l->execute();$l->close();
                    if($bonusAmount>0){$entryKey='channel-bonus:manual:'.$id;$entryType='channel_bonus';$l=$conn->prepare('INSERT IGNORE INTO saas_wallet_ledger(user_id,entry_key,entry_type,amount,balance_before,balance_after,created_at) VALUES (?,?,?,?,?,?,NOW())');$l->bind_param('issddd',$uid,$entryKey,$entryType,$bonusAmount,$depositAfter,$after);$l->execute();$l->close();}
                }
                $status='approved';$up=$conn->prepare("UPDATE app_deposit_requests SET status=?,admin_note=?,credited_at=NOW(),updated_at=NOW() WHERE id=? AND status='pending'");$up->bind_param('ssi',$status,$note,$id);if(!$up->execute()||$up->affected_rows!==1){$up->close();throw new RuntimeException('Deposit request state changed before processing.');}$up->close();
            }else{
                $status='rejected';$up=$conn->prepare("UPDATE app_deposit_requests SET status=?,admin_note=?,updated_at=NOW() WHERE id=? AND status='pending'");$up->bind_param('ssi',$status,$note,$id);if(!$up->execute()||$up->affected_rows!==1){$up->close();throw new RuntimeException('Deposit request state changed before processing.');}$up->close();
            }
            $conn->commit();$bonusAmount=isset($bonusAmount)?$bonusAmount:0.0;app_audit(admin_name(),'manual_deposit.'.$action,'deposit_request',(string)$id,['note'=>$note,'bonus'=>$bonusAmount,'bonus_rule_id'=>(int)($bonus['rule_id']??0)]);$uid=(int)$req['user_id'];$verb=$action==='approve'?'approved':'rejected';$bonusText=$bonusAmount>0?' Channel bonus ₹'.number_format($bonusAmount,2).' was added.':'';admin_notify_user($uid,'Deposit '.ucfirst($verb),'Your deposit request '.$req['reference_no'].' for ₹'.number_format((float)$req['amount'],2).' was '.$verb.'.'.$bonusText,'deposit');admin_flash('success','Deposit request '.$verb.'.'.$bonusText);
        }catch(Throwable $e){$conn->rollback();admin_flash('error',$e->getMessage());}
    }
    header('Location: manual_deposits.php');exit;
}

$status=preg_replace('/[^a-z]/','',(string)($_GET['status']??'pending'));if(!in_array($status,['pending','approved','rejected','all'],true))$status='pending';
$where=$status==='all'?'1=1':"d.status='".$conn->real_escape_string($status)."'";
$sql="SELECT d.*,s.mobile FROM app_deposit_requests d LEFT JOIN shonu_subjects s ON s.id=d.user_id WHERE $where ORDER BY d.id DESC LIMIT 200";$items=[];$res=$conn->query($sql);while($res&&($row=$res->fetch_assoc()))$items[]=$row;
admin_page_header('Manual Deposit Requests','payments');
?>
<div class="panel-head"><div><h2>Deposit approval queue</h2><p>Transaction-safe approvals. A request can be credited only once.</p></div><div class="actions"><?php foreach(['pending','approved','rejected','all'] as $s): ?><a class="btn <?= $status===$s?'':'secondary' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?></div></div>
<div class="card panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>User</th><th>Method</th><th>Amount</th><th>Reference</th><th>Receipt</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
<?php if(!$items): ?><tr><td colspan="9" class="empty">No deposit requests found.</td></tr><?php else: foreach($items as $i): ?><tr><td>#<?= (int)$i['id'] ?></td><td><?= admin_h($i['mobile']?:$i['user_id']) ?></td><td><?= admin_h($i['method_code']) ?></td><td>₹<?= number_format((float)$i['amount'],2) ?></td><td><?= admin_h($i['reference_no']) ?></td><td><?php if($i['receipt_path']): ?><a class="btn secondary" target="_blank" href="..<?= admin_h($i['receipt_path']) ?>">View PNG</a><?php else: ?>—<?php endif; ?></td><td><span class="pill <?= admin_h($i['status']) ?>"><?= admin_h(ucfirst($i['status'])) ?></span></td><td><?= admin_h($i['created_at']) ?></td><td><?php if($i['status']==='pending'): ?><form method="post" class="actions" onsubmit="return confirm('Process this deposit request?')"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="request_id" value="<?= (int)$i['id'] ?>"><input class="input" style="min-width:140px" name="note" maxlength="255" placeholder="Admin note"><button class="btn good" name="action" value="approve">Approve</button><button class="btn danger" name="action" value="reject">Reject</button></form><?php else: ?><?= admin_h($i['admin_note']?:'Processed') ?><?php endif; ?></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
<?php admin_page_footer(); ?>
