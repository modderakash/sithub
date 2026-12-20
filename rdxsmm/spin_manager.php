<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'save_prize');
    try {
        if ($action === 'settings') {
            $enabled = isset($_POST['spin_enabled']) ? '1' : '0';
            $limit = max(0, min(100, (int)($_POST['daily_spin_limit'] ?? 1)));
            app_set_setting('spin_enabled', $enabled, 'General');
            app_set_setting('daily_spin_limit', (string)$limit, 'General');
            admin_audit('spin_settings_updated', 'spin', null, ['enabled'=>$enabled,'daily_limit'=>$limit]);
            admin_flash('success', 'Spin settings updated.');
        } elseif ($action === 'grant') {
            $uid = (int)($_POST['user_id'] ?? 0);
            $spins = max(1, min(1000, (int)($_POST['spins'] ?? 0)));
            if (!admin_user_exists($uid)) throw new RuntimeException('User was not found.');
            $stmt = $conn->prepare('INSERT INTO shonu_turntable(user_id,invited_wheel_amount,total_spins) VALUES (?,0,?) ON DUPLICATE KEY UPDATE total_spins=total_spins+VALUES(total_spins)');
            $stmt->bind_param('ii', $uid, $spins);$stmt->execute();$stmt->close();
            admin_audit('spins_granted', 'user', (string)$uid, ['spins'=>$spins]);
            admin_notify_user($uid, 'Spins added', $spins.' spin(s) were added to your account.', 'bonus');
            admin_flash('success', $spins.' spin(s) granted to user #'.$uid.'.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM app_spin_prizes WHERE id=?');
            $stmt->bind_param('i', $id);$stmt->execute();$stmt->close();
            admin_audit('spin_prize_deleted', 'spin_prize', (string)$id);
            admin_flash('success', 'Prize removed.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $label = trim((string)($_POST['label'] ?? ''));
            $amount = round(max(0, (float)($_POST['amount'] ?? 0)), 2);
            $weight = max(1, min(100000, (int)($_POST['weight'] ?? 1)));
            $first = isset($_POST['first_spin']) ? 1 : 0;
            $enabled = isset($_POST['enabled']) ? 1 : 0;
            $sort = (int)($_POST['sort_order'] ?? 0);
            if ($label === '') throw new RuntimeException('Prize label is required.');
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE app_spin_prizes SET label=?,amount=?,weight=?,first_spin=?,enabled=?,sort_order=?,updated_at=NOW() WHERE id=?');
                $stmt->bind_param('sdiiiii',$label,$amount,$weight,$first,$enabled,$sort,$id);
            } else {
                $stmt = $conn->prepare('INSERT INTO app_spin_prizes(label,amount,weight,first_spin,enabled,sort_order,updated_at) VALUES (?,?,?,?,?,?,NOW())');
                $stmt->bind_param('sdiiii',$label,$amount,$weight,$first,$enabled,$sort);
            }
            $stmt->execute();$saved=$id>0?$id:(int)$conn->insert_id;$stmt->close();
            admin_audit('spin_prize_saved', 'spin_prize', (string)$saved);
            admin_flash('success', 'Spin prize saved.');
        }
    } catch (Throwable $e) {
        admin_flash('error', $e->getMessage());
    }
    header('Location: spin_manager.php');exit;
}

$edit = null;
if (($editId=(int)($_GET['edit'] ?? 0)) > 0) {
    $stmt=$conn->prepare('SELECT * FROM app_spin_prizes WHERE id=?');$stmt->bind_param('i',$editId);$stmt->execute();$result=$stmt->get_result();$edit=$result?$result->fetch_assoc():null;$stmt->close();
}
$prizes=[];$result=$conn->query('SELECT * FROM app_spin_prizes ORDER BY first_spin DESC,sort_order,id');while($result&&($row=$result->fetch_assoc()))$prizes[]=$row;
$logs=[];$result=$conn->query('SELECT l.*,s.mobile FROM shonu_turntable_spins l LEFT JOIN shonu_subjects s ON s.id=l.user_id ORDER BY l.id DESC LIMIT 50');while($result&&($row=$result->fetch_assoc()))$logs[]=$row;
admin_page_header('Spin Manager','spin');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Control spin availability and weighted prizes</h2><p>Prizes are selected server-side from enabled records and credited to the protected turntable balance.</p></div><div class="card live-mini"><h3>Spin status</h3><div class="live-stat"><strong><?=app_setting_bool('spin_enabled',true)?'Enabled':'Paused'?></strong><span><?=count($prizes)?> prize records</span></div></div></div>
<div class="grid two" style="align-items:start;margin-bottom:16px">
  <form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="action" value="settings"><div class="panel-head"><div><h2>Spin settings</h2><p>The daily grant is added once and never overwrites admin-granted spins.</p></div></div><div class="form-grid"><label>Daily spin limit<input class="input" type="number" min="0" max="100" name="daily_spin_limit" value="<?=(int)app_setting('daily_spin_limit','1')?>"></label><label class="check"><input type="checkbox" name="spin_enabled" value="1" <?=app_setting_bool('spin_enabled',true)?'checked':''?>> Feature enabled</label></div><button class="btn" style="margin-top:14px">Save settings</button></form>
  <form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="action" value="grant"><div class="panel-head"><div><h2>Grant spins</h2><p>Add spins without changing the current balance.</p></div></div><div class="form-grid"><label>User ID<input class="input" type="number" min="1" name="user_id" required></label><label>Number of spins<input class="input" type="number" min="1" max="1000" name="spins" value="1" required></label></div><button class="btn" style="margin-top:14px">Grant spins</button></form>
</div>
<div class="grid" style="grid-template-columns:minmax(320px,.7fr) minmax(0,1.4fr);align-items:start">
  <form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><div class="panel-head"><div><h2><?=$edit?'Edit':'Add'?> prize</h2><p>Weight controls its chance inside the selected pool.</p></div></div><label>Label<input class="input" name="label" maxlength="100" value="<?=admin_h($edit['label']??'')?>" required></label><div class="form-grid" style="margin-top:12px"><label>Amount<input class="input" type="number" min="0" step="0.01" name="amount" value="<?=admin_h($edit['amount']??'0')?>"></label><label>Weight<input class="input" type="number" min="1" name="weight" value="<?=(int)($edit['weight']??1)?>"></label><label>Sort<input class="input" type="number" name="sort_order" value="<?=(int)($edit['sort_order']??0)?>"></label><div><label class="check"><input type="checkbox" name="first_spin" value="1" <?=!empty($edit['first_spin'])?'checked':''?>> First-spin pool</label><label class="check"><input type="checkbox" name="enabled" value="1" <?=!isset($edit['enabled'])||$edit['enabled']?'checked':''?>> Enabled</label></div></div><div class="actions" style="margin-top:14px"><button class="btn">Save prize</button><?php if($edit):?><a class="btn secondary" href="spin_manager.php">Cancel</a><?php endif;?></div></form>
  <div class="card panel"><div class="table-wrap"><table><thead><tr><th>Prize</th><th>Amount</th><th>Weight</th><th>Pool</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$prizes):?><tr><td colspan="6" class="empty">No prizes configured.</td></tr><?php endif;?><?php foreach($prizes as $row):?><tr><td><?=admin_h($row['label'])?></td><td>₹<?=number_format((float)$row['amount'],2)?></td><td><?=(int)$row['weight']?></td><td><?=$row['first_spin']?'First spin':'Regular'?></td><td><span class="pill <?=$row['enabled']?'enabled':'disabled'?>"><?=$row['enabled']?'Enabled':'Paused'?></span></td><td><div class="actions"><a class="btn secondary" href="?edit=<?=(int)$row['id']?>">Edit</a><form method="post"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this prize?')">Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div></div>
</div>
<div class="card panel" style="margin-top:16px"><div class="panel-head"><div><h2>Latest spin activity</h2><p>Last 50 server-recorded spins.</p></div></div><div class="table-wrap"><table><thead><tr><th>User</th><th>Prize</th><th>Time</th></tr></thead><tbody><?php if(!$logs):?><tr><td colspan="3" class="empty">No spin activity yet.</td></tr><?php endif;?><?php foreach($logs as $row):?><tr><td>#<?=(int)$row['user_id']?> · <?=admin_h($row['mobile']?:$row['user_name'])?></td><td>₹<?=number_format((float)$row['prize_amount'],2)?></td><td><?=admin_h($row['spin_time'])?></td></tr><?php endforeach;?></tbody></table></div></div>
<style>@media(max-width:900px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
