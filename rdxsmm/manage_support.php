<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    admin_verify_csrf();
    $kind=(string)($_POST['kind']??'');
    if($kind==='ticket' && app_table_exists('app_support_tickets')){
        $id=(int)($_POST['id']??0);
        $status=(string)($_POST['status']??'pending');
        $note=trim((string)($_POST['admin_note']??''));
        $allowed=['pending','in_review','approved','resolved','rejected','closed'];
        if($id>0 && in_array($status,$allowed,true)){
            $owner=null;$find=$conn->prepare('SELECT user_id FROM app_support_tickets WHERE id=? LIMIT 1');if($find){$find->bind_param('i',$id);$find->execute();$find->bind_result($owner);$find->fetch();$find->close();}
            $stmt=$conn->prepare("UPDATE app_support_tickets SET status=?,admin_note=?,updated_at=NOW(),closed_at=CASE WHEN ? IN ('resolved','rejected','closed') THEN COALESCE(closed_at,NOW()) ELSE NULL END WHERE id=?");
            if($stmt){$stmt->bind_param('sssi',$status,$note,$status,$id);$stmt->execute();$stmt->close();$message='Ticket #'.$id.' updated.';admin_audit('support_ticket_update','support_ticket',(string)$id,['status'=>$status]);if((int)$owner>0)admin_notify_user((int)$owner,'Support ticket updated','Ticket #'.$id.' is now '.str_replace('_',' ',$status).($note!==''?'. Note: '.$note:''),'support');}
        }
    } elseif($kind==='legacy' && app_table_exists('issues')){
        $id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'Pending');
        if($id>0 && in_array($status,['Pending','Approved','Rejected'],true)){$stmt=$conn->prepare('UPDATE issues SET status=? WHERE id=?');if($stmt){$stmt->bind_param('si',$status,$id);$stmt->execute();$stmt->close();$message='Legacy issue #'.$id.' updated.';}}
    }
}

$statusFilter=(string)($_GET['status']??'');$categoryFilter=(string)($_GET['category']??'');
$tickets=[];$categories=[];
if(app_table_exists('app_support_tickets')){
    $r=$conn->query("SELECT DISTINCT category FROM app_support_tickets ORDER BY category");while($r&&($x=$r->fetch_assoc()))$categories[]=$x['category'];
    $where=[];$params=[];$types='';
    if($statusFilter!==''){$where[]='t.status=?';$params[]=$statusFilter;$types.='s';}
    if($categoryFilter!==''){$where[]='t.category=?';$params[]=$categoryFilter;$types.='s';}
    $sql="SELECT t.id,t.user_id,t.category,t.subject,t.message,t.reference_no,t.amount,t.status,t.priority,t.admin_note,t.created_at,t.updated_at,s.mobile,k.motta FROM app_support_tickets t LEFT JOIN shonu_subjects s ON s.id=t.user_id LEFT JOIN shonu_kaichila k ON k.balakedara=t.user_id".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY t.id DESC LIMIT 300";
    $stmt=$conn->prepare($sql);
    if($stmt){if($params)$stmt->bind_param($types,...$params);$stmt->execute();$stmt->bind_result($id,$uid,$cat,$sub,$msg,$ref,$amt,$st,$priority,$note,$created,$updated,$mobile,$wallet);while($stmt->fetch())$tickets[]=compact('id','uid','cat','sub','msg','ref','amt','st','priority','note','created','updated','mobile','wallet');$stmt->close();}
}
$legacy=[];
if(app_table_exists('issues')){
    try{$r=$conn->query('SELECT * FROM issues ORDER BY created_at DESC LIMIT 100');while($r&&($x=$r->fetch_assoc()))$legacy[]=$x;}catch(Throwable $e){error_log('[manage_support legacy] '.$e->getMessage());}
}

admin_page_header('Support Operations','support');
?>
<?php if($message):?><div class="alert success"><?=admin_h($message)?></div><?php endif;?>
<div class="hero-strip">
  <article class="card hero-card"><span class="badge"><i class="fa-solid fa-headset"></i> Unified support</span><h2>Self-service tickets and live conversations in one operations workspace.</h2><p>Review first-party support requests with user ID, mobile, wallet context, references and admin notes. The public support icon now opens the self-service center and live chat remains available for real-time help.</p><div class="hero-actions"><a class="btn" href="live_chat.php"><i class="fa-solid fa-comments"></i> Open Live Chat</a><a class="btn secondary" href="../support-center.php" target="_blank"><i class="fa-solid fa-globe"></i> Preview Support Center</a></div></article>
  <article class="card live-mini"><h3>Support queue</h3><div class="live-stat"><div><span>Self-service tickets</span><strong><?=number_format(count($tickets))?></strong></div><div style="text-align:right"><span>Legacy issues</span><strong><?=number_format(count($legacy))?></strong></div></div><div class="health-item" style="margin-top:18px"><span>Support center</span><span class="pill <?=app_setting_bool('support_center_enabled',true)?'enabled':'disabled'?>"><?=app_setting_bool('support_center_enabled',true)?'Enabled':'Disabled'?></span></div></article>
</div>

<div class="card panel" style="margin-bottom:16px">
 <div class="panel-head"><div><h2>Filter queue</h2><p>Filter by status and self-service category.</p></div></div>
 <form class="form-grid" method="get">
  <div class="field"><label>Status</label><select name="status"><option value="">All statuses</option><?php foreach(['pending','in_review','approved','resolved','rejected','closed'] as $s):?><option value="<?=$s?>" <?=$statusFilter===$s?'selected':''?>><?=admin_h(ucwords(str_replace('_',' ',$s)))?></option><?php endforeach;?></select></div>
  <div class="field"><label>Category</label><select name="category"><option value="">All categories</option><?php foreach($categories as $c):?><option value="<?=admin_h($c)?>" <?=$categoryFilter===$c?'selected':''?>><?=admin_h(ucwords(str_replace('_',' ',$c)))?></option><?php endforeach;?></select></div>
  <div class="actions"><button class="btn" type="submit"><i class="fa-solid fa-filter"></i> Apply Filter</button><a class="btn secondary" href="manage_support.php">Reset</a></div>
 </form>
</div>

<div class="card panel">
 <div class="panel-head"><div><h2>Self-service support tickets</h2><p>Requests submitted from the new BDG Self Service Center.</p></div><span class="pill warning"><?=count($tickets)?> loaded</span></div>
 <div class="table-wrap"><table><thead><tr><th>Ticket</th><th>User context</th><th>Request</th><th>Reference</th><th>Status</th><th>Review</th></tr></thead><tbody>
 <?php if(!$tickets):?><tr><td colspan="6" class="empty">No support tickets found.</td></tr><?php else:foreach($tickets as $t):?>
 <tr>
  <td><strong>#<?=admin_h($t['id'])?></strong><br><small><?=admin_h($t['created'])?></small></td>
  <td><strong>ID <?=admin_h($t['uid'])?></strong><br><small><?=admin_h($t['mobile']?:'No mobile')?> · ₹<?=number_format((float)($t['wallet']??0),2)?></small></td>
  <td style="min-width:260px"><strong><?=admin_h($t['sub'])?></strong><br><small><?=admin_h(ucwords(str_replace('_',' ',$t['cat'])))?> · <?=admin_h($t['priority'])?></small><p style="white-space:normal;color:#9ba7bd;max-width:420px"><?=nl2br(admin_h($t['msg']))?></p></td>
  <td><?=admin_h($t['ref']?:'—')?><?php if($t['amt']!==null):?><br><small>₹<?=number_format((float)$t['amt'],2)?></small><?php endif;?></td>
  <td><span class="pill <?=in_array($t['st'],['approved','resolved','closed'],true)?'enabled':($t['st']==='rejected'?'danger':'warning')?>"><?=admin_h($t['st'])?></span></td>
  <td style="min-width:260px"><form method="post"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="kind" value="ticket"><input type="hidden" name="id" value="<?=admin_h($t['id'])?>"><div class="field"><select name="status"><?php foreach(['pending','in_review','approved','resolved','rejected','closed'] as $st):?><option value="<?=$st?>" <?=$t['st']===$st?'selected':''?>><?=admin_h(ucwords(str_replace('_',' ',$st)))?></option><?php endforeach;?></select></div><div class="field"><textarea name="admin_note" placeholder="Admin note to user"><?=admin_h($t['note']??'')?></textarea></div><button class="btn" type="submit"><i class="fa-solid fa-check"></i> Save</button></form></td>
 </tr>
 <?php endforeach;endif;?>
 </tbody></table></div>
</div>

<?php if($legacy):?><div class="card panel" style="margin-top:16px"><div class="panel-head"><div><h2>Legacy support issues</h2><p>Original issue records remain available without changing the previous flow.</p></div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Type</th><th>Account</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($legacy as $r):?><tr><td>#<?=admin_h($r['id']??'')?></td><td><?=admin_h($r['issue_type']??'')?></td><td><?=admin_h($r['account']??'')?></td><td><?=admin_h(($r['withdrawal_amount']??'')?:($r['amount_deposit']??'—'))?></td><td><span class="pill warning"><?=admin_h($r['status']??'Pending')?></span></td><td><form method="post" class="actions"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="kind" value="legacy"><input type="hidden" name="id" value="<?=admin_h($r['id']??0)?>"><button class="btn good" name="status" value="Approved">Approve</button><button class="btn danger" name="status" value="Rejected">Reject</button></form></td></tr><?php endforeach;?></tbody></table></div></div><?php endif;?>
<?php admin_page_footer(); ?>
