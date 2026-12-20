<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if($_SERVER['REQUEST_METHOD']==='POST'){
    admin_verify_csrf();$userId=(int)($_POST['user_id']??0);$inviter=trim((string)($_POST['inviter_code']??''));
    try{
        if($userId<1||$inviter==='')throw new RuntimeException('User ID and inviter own code are required.');
        $stmt=$conn->prepare('SELECT owncode FROM shonu_subjects WHERE id=? LIMIT 1');$stmt->bind_param('i',$userId);$stmt->execute();$stmt->bind_result($userOwn);if(!$stmt->fetch()){$stmt->close();throw new RuntimeException('User was not found.');}$stmt->close();
        $stmt=$conn->prepare('SELECT id,owncode,code,code1,code2,code3,code4 FROM shonu_subjects WHERE owncode=? LIMIT 1');$stmt->bind_param('s',$inviter);$stmt->execute();$stmt->bind_result($inviterId,$direct,$code1,$code2,$code3,$code4,$code5);if(!$stmt->fetch()){$stmt->close();throw new RuntimeException('Inviter own code was not found.');}$stmt->close();
        if((int)$inviterId===$userId)throw new RuntimeException('A user cannot invite their own account.');$chain=[$direct,$code1,$code2,$code3,$code4,$code5];if(in_array($userOwn,$chain,true))throw new RuntimeException('This change would create a referral cycle.');
        $stmt=$conn->prepare('UPDATE shonu_subjects SET code=?,code1=?,code2=?,code3=?,code4=?,code5=? WHERE id=?');$stmt->bind_param('ssssssi',$direct,$code1,$code2,$code3,$code4,$code5,$userId);$stmt->execute();$stmt->close();admin_audit('referral_parent_changed','user',(string)$userId,['inviter'=>$direct]);admin_notify_user($userId,'Referral updated','Your referral relationship was updated by an administrator.','general');admin_flash('success','Referral hierarchy updated safely.');
    }catch(Throwable $e){admin_flash('error',$e->getMessage());}
    header('Location: referrals.php');exit;
}

$q=trim((string)($_GET['q']??''));$rows=[];if($q!==''){$like='%'.$q.'%';$stmt=$conn->prepare('SELECT u.id,u.mobile,u.owncode,u.code,u.code1,u.code2,u.code3,u.code4,u.code5,p.id parent_id,p.mobile parent_mobile FROM shonu_subjects u LEFT JOIN shonu_subjects p ON p.owncode=u.code WHERE CAST(u.id AS CHAR)=? OR u.mobile LIKE ? OR u.owncode LIKE ? ORDER BY u.id DESC LIMIT 100');$stmt->bind_param('sss',$q,$like,$like);$stmt->execute();$result=$stmt->get_result();while($result&&($row=$result->fetch_assoc()))$rows[]=$row;$stmt->close();}
admin_page_header('Referral Manager','referrals');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Manage real referral relationships</h2><p>Search a user, review the five-level chain and assign a verified inviter. Cycle protection prevents invalid trees.</p></div><div class="card live-mini"><h3>Results</h3><div class="live-stat"><strong><?=count($rows)?></strong><span>Matching users</span></div></div></div>
<form method="get" class="card form-card" style="margin-bottom:16px"><div class="actions"><input class="input" name="q" value="<?=admin_h($q)?>" placeholder="User ID, mobile or own code" required><button class="btn">Search referral</button><?php if($q!==''):?><a class="btn secondary" href="referrals.php">Clear</a><?php endif;?></div></form>
<div class="card panel"><div class="table-wrap"><table><thead><tr><th>User</th><th>Current inviter</th><th>Five-level chain</th><th>Change inviter</th></tr></thead><tbody><?php if($q==='' ):?><tr><td colspan="4" class="empty">Search for a user to manage referrals.</td></tr><?php elseif(!$rows):?><tr><td colspan="4" class="empty">No matching user found.</td></tr><?php endif;?><?php foreach($rows as $row):?><tr><td><strong>#<?=(int)$row['id']?> · <?=admin_h($row['mobile'])?></strong><br><small>Own code: <?=admin_h($row['owncode'])?></small></td><td><?=admin_h($row['code']?:'No inviter')?><br><small><?= $row['parent_id']?'User #'.(int)$row['parent_id'].' · '.admin_h($row['parent_mobile']):'Not resolved' ?></small></td><td><small>L1 <?=admin_h($row['code1']?:'—')?> · L2 <?=admin_h($row['code2']?:'—')?> · L3 <?=admin_h($row['code3']?:'—')?> · L4 <?=admin_h($row['code4']?:'—')?> · L5 <?=admin_h($row['code5']?:'—')?></small></td><td><form method="post" class="actions" onsubmit="return confirm('Change this user referral hierarchy?')"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$row['id']?>"><input class="input" name="inviter_code" placeholder="New inviter own code" required><button class="btn">Update</button></form></td></tr><?php endforeach;?></tbody></table></div></div>
<?php admin_page_footer(); ?>
