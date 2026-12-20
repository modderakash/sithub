<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $ids = $_POST['method_id'] ?? [];
    foreach ($ids as $rawId) {
        $id=(int)$rawId; if($id<1) continue;
        $enabled=isset($_POST['enabled'][$id])?1:0;
        $name=trim((string)($_POST['name'][$id]??''));
        $sort=(int)($_POST['sort'][$id]??0);
        $min=max(0,(float)($_POST['min'][$id]??0));
        $max=max($min,(float)($_POST['max'][$id]??0));
        $instructions=trim((string)($_POST['instructions'][$id]??''));
        $config=trim((string)($_POST['config'][$id]??'{}'));
        if(json_decode($config,true)===null && strtolower($config)!=='null') $config='{}';
        $stmt=$conn->prepare('UPDATE app_payment_methods SET name=?,enabled=?,sort_order=?,min_amount=?,max_amount=?,instructions=?,config_json=?,updated_at=NOW() WHERE id=?');
        $stmt->bind_param('siiddssi',$name,$enabled,$sort,$min,$max,$instructions,$config,$id);$stmt->execute();$stmt->close();
    }
    app_audit(admin_name(),'payment_methods.updated','payment_methods');
    admin_flash('success','Payment method controls updated.');
    header('Location: payment_methods.php');exit;
}

$methods=[];$res=$conn->query('SELECT * FROM app_payment_methods ORDER BY sort_order,id');while($res&&($r=$res->fetch_assoc()))$methods[]=$r;
admin_page_header('Payment Methods','payments');
?>
<form method="post">
<input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
<div class="panel-head"><div><h2>Admin-controlled payment UI</h2><p>Enable or disable methods, set limits, change display labels and instructions. These methods feed the manual deposit API.</p></div><div class="actions"><a class="btn secondary" href="manual_deposits.php">Deposit requests</a><button class="btn" type="submit">Save methods</button></div></div>
<div class="grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
<?php foreach($methods as $m): $id=(int)$m['id']; ?>
<article class="card form-card">
  <input type="hidden" name="method_id[]" value="<?= $id ?>">
  <div class="panel-head"><div><h2><?= admin_h($m['name']) ?></h2><p><?= admin_h($m['code']) ?> · <?= admin_h($m['method_type']) ?></p></div><label class="switch"><input type="checkbox" name="enabled[<?= $id ?>]" value="1" <?= $m['enabled']?'checked':'' ?>><span class="slider"></span></label></div>
  <div class="form-grid">
    <div class="field"><label>Display name</label><input name="name[<?= $id ?>]" value="<?= admin_h($m['name']) ?>"></div>
    <div class="field"><label>Sort order</label><input type="number" name="sort[<?= $id ?>]" value="<?= (int)$m['sort_order'] ?>"></div>
    <div class="field"><label>Minimum amount</label><input type="number" step="0.01" name="min[<?= $id ?>]" value="<?= admin_h($m['min_amount']) ?>"></div>
    <div class="field"><label>Maximum amount</label><input type="number" step="0.01" name="max[<?= $id ?>]" value="<?= admin_h($m['max_amount']) ?>"></div>
  </div>
  <div class="field" style="margin-top:14px"><label>Customer instructions</label><textarea name="instructions[<?= $id ?>]"><?= admin_h($m['instructions']) ?></textarea></div>
  <div class="field" style="margin-top:14px"><label>Advanced config JSON (UPI ID, account label, QR path, etc.)</label><textarea name="config[<?= $id ?>]" spellcheck="false"><?= admin_h($m['config_json'] ?: '{}') ?></textarea></div>
</article>
<?php endforeach; ?>
</div>
<div class="actions" style="justify-content:flex-end;margin-top:18px"><button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save payment methods</button></div>
</form>
<style>@media(max-width:850px){.pro-content form>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
