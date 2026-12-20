<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$tableReady=app_table_exists('deyya');
if($_SERVER['REQUEST_METHOD']==='POST'){
    admin_verify_csrf();$action=(string)($_POST['action']??'');$id=(int)($_POST['id']??0);
    try{
        if(!$tableReady)throw new RuntimeException('The legacy UPI table (deyya) is missing.');
        if($action==='add'){
            $upi=strtolower(trim((string)($_POST['upi_id']??'')));if(!preg_match('/^[a-z0-9._-]{2,}@[a-z0-9.-]{2,}$/i',$upi))throw new RuntimeException('Enter a valid UPI ID.');
            $activate=isset($_POST['activate'])?1:0;$conn->begin_transaction();if($activate)$conn->query("UPDATE deyya SET sthiti=0 WHERE sthiti=1");$stmt=$conn->prepare('INSERT INTO deyya(maulya,sthiti) VALUES (?,?)');$stmt->bind_param('si',$upi,$activate);$stmt->execute();$id=(int)$conn->insert_id;$stmt->close();$conn->commit();admin_audit('upi_added','upi_account',(string)$id,['active'=>$activate]);admin_flash('success','UPI account added'.($activate?' and activated.':'.'));
        }elseif($action==='activate'&&$id>0){
            $conn->begin_transaction();$conn->query('UPDATE deyya SET sthiti=0 WHERE sthiti=1');$stmt=$conn->prepare('UPDATE deyya SET sthiti=1 WHERE shonu=?');$stmt->bind_param('i',$id);$stmt->execute();if($stmt->affected_rows!==1)throw new RuntimeException('UPI account was not found.');$stmt->close();$stmt=$conn->prepare('SELECT maulya FROM deyya WHERE shonu=?');$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($activeUpi);$stmt->fetch();$stmt->close();
            if(app_table_exists('app_payment_methods')){$result=$conn->query("SELECT config_json FROM app_payment_methods WHERE code='manual_upi' LIMIT 1");$row=$result?$result->fetch_assoc():null;$config=json_decode((string)($row['config_json']??'{}'),true)?:[];$config['upi_id']=$activeUpi;$json=json_encode($config,JSON_UNESCAPED_SLASHES);$stmt=$conn->prepare("UPDATE app_payment_methods SET config_json=?,updated_at=NOW() WHERE code='manual_upi'");$stmt->bind_param('s',$json);$stmt->execute();$stmt->close();}
            $conn->commit();admin_audit('upi_activated','upi_account',(string)$id);admin_flash('success','Active UPI account updated.');
        }elseif($action==='delete'&&$id>0){
            $stmt=$conn->prepare('DELETE FROM deyya WHERE shonu=? AND sthiti=0');$stmt->bind_param('i',$id);$stmt->execute();$deleted=$stmt->affected_rows;$stmt->close();if(!$deleted)throw new RuntimeException('Active UPI cannot be deleted. Activate another account first.');admin_audit('upi_deleted','upi_account',(string)$id);admin_flash('success','Inactive UPI account deleted.');
        }
    }catch(Throwable $e){try{$conn->rollback();}catch(Throwable $ignored){}admin_flash('error',$e->getMessage());}
    header('Location: addupi.php');exit;
}
$rows=[];if($tableReady){$result=$conn->query('SELECT shonu,maulya,sthiti FROM deyya ORDER BY sthiti DESC,shonu DESC');while($result&&($row=$result->fetch_assoc()))$rows[]=$row;}$active=array_values(array_filter($rows,fn($r)=>(int)$r['sthiti']===1));
admin_page_header('UPI Account Manager','payments');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Configure the real active UPI account</h2><p>User deposit pages use the single account marked Active. New records can be activated immediately.</p></div><div class="card live-mini"><h3>Payment readiness</h3><div class="live-stat"><strong><?=count($active)?'Ready':'Setup required'?></strong><span><?=count($rows)?> configured account(s)</span></div></div></div>
<?php if(!$tableReady):?><div class="alert error">The original database table <code>deyya</code> is missing. Import the original project database before adding UPI accounts.</div><?php endif;?>
<div class="grid" style="grid-template-columns:minmax(320px,.7fr) minmax(0,1.3fr);align-items:start">
<form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="action" value="add"><div class="panel-head"><div><h2>Add UPI ID</h2><p>The ID is validated before storage.</p></div></div><div class="field"><label>UPI ID</label><input name="upi_id" placeholder="merchant@bank" required></div><label style="display:flex;gap:9px;align-items:center;margin-top:14px"><input type="checkbox" name="activate" value="1" checked> Activate this account now</label><button class="btn" type="submit" style="margin-top:14px" <?=$tableReady?'':'disabled'?>>Add account</button></form>
<div class="card panel"><div class="panel-head"><div><h2>Configured accounts</h2><p>Exactly one account should be active.</p></div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>UPI ID</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="4" class="empty">No UPI accounts configured.</td></tr><?php endif;?><?php foreach($rows as $row):?><tr><td>#<?=(int)$row['shonu']?></td><td><strong><?=admin_h($row['maulya'])?></strong></td><td><span class="pill <?=$row['sthiti']?'enabled':'disabled'?>"><?=$row['sthiti']?'Active':'Inactive'?></span></td><td><?php if(!$row['sthiti']):?><form method="post" class="actions"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$row['shonu']?>"><button class="btn good" name="action" value="activate">Activate</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this inactive UPI ID?')">Delete</button></form><?php else:?><span class="pill enabled">Used by deposits</span><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div>
</div><style>@media(max-width:850px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
