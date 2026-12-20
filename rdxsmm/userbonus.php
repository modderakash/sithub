<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$bonusTypes = [
    3 => ['Red envelope', 'hodike_balakedara'],
    8 => ['Agent red envelope recharge', 'agent_red_envelope_recharge_table'],
    10 => ['Recharge gift', 'recharge_gift_table'],
    13 => ['Bonus recharge', 'bonus_recharge_table'],
    14 => ['First full gift', 'first_full_gift_table'],
    20 => ['Invite bonus', 'invite_bonus_table'],
    25 => ['Card binding gift', 'card_binding_gift_table'],
    107 => ['Weekly Awards', 'weekly_awards_table'],
    124 => ['Agent Bonus', 'agent_bonus_table'],
    118 => ['Daily Awards', 'daily_awards_table'],
    117 => ['New member game bonus', 'new_members_bonus_table'],
    115 => ['Return Awards', 'return_awards_table'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $type = (int)($_POST['type'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $remark = trim((string)($_POST['remark'] ?? ''));

    if ($userId <= 0 || $amount <= 0 || !isset($bonusTypes[$type])) {
        admin_flash('error', 'Please provide a valid user, bonus type and positive amount.');
    } else {
        [$label, $table] = $bonusTypes[$type];
        if (!app_table_exists($table)) {
            admin_flash('error', "The required bonus table ({$table}) does not exist on this database.");
        } else {
            $serial = 'Admin-' . date('YmdHis');
            $date = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO `{$table}` (userkani, price, serial, shonu, remark) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                admin_flash('error', 'Unable to prepare the bonus transaction for this bonus type.');
            } else {
                $stmt->bind_param('idsss', $userId, $amount, $serial, $date, $remark);
                $stmt->execute();
                $ok = $stmt->affected_rows > 0;
                $error = $stmt->error;
                $stmt->close();
                if ($ok) {
                    admin_audit('bonus_assigned', 'user', (string)$userId, ['type' => $type, 'label' => $label, 'amount' => $amount, 'table' => $table]);
                    admin_flash('success', $label . ' bonus was recorded successfully.');
                } else {
                    error_log('[user bonus] ' . $error);
                    admin_flash('error', 'The bonus could not be recorded. Verify the destination table structure.');
                }
            }
        }
    }
    header('Location: userbonus.php');
    exit;
}

admin_page_header('Bonus Manager', 'bonus');
?>
<div class="hero-strip">
  <div class="card hero-card"><h2>Assign configured promotional bonuses</h2><p>Select an existing bonus ledger, target user and amount. The manager validates that the required legacy table exists before writing and records an admin audit event.</p></div>
  <div class="card live-mini"><h3>Bonus types</h3><div class="live-stat"><strong><?= count($bonusTypes) ?></strong><span>Available mappings</span></div></div>
</div>
<div class="grid" style="grid-template-columns:minmax(340px,.9fr) minmax(0,1.1fr);align-items:start">
  <form class="card form-card" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
    <div class="panel-head"><div><h2>Assign bonus</h2><p>Uses the project’s existing bonus tables.</p></div></div>
    <div class="form-grid">
      <div class="field"><label>User ID</label><input type="number" name="user_id" min="1" required></div>
      <div class="field"><label>Amount</label><input type="number" name="amount" min="0.01" step="0.01" required></div>
      <div class="field" style="grid-column:1/-1"><label>Bonus type</label><select name="type" required><?php foreach ($bonusTypes as $id => [$name, $table]): ?><option value="<?= $id ?>"><?= admin_h($name) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="grid-column:1/-1"><label>Remark</label><textarea name="remark" maxlength="500" placeholder="Reason or internal reference"></textarea></div>
    </div>
    <div class="actions" style="margin-top:15px"><button class="btn" type="submit"><i class="fa-solid fa-gift"></i> Record bonus</button></div>
  </form>
  <div class="card panel"><div class="panel-head"><div><h2>Configured ledgers</h2><p>Green rows are available on the current database; unavailable rows are not written to.</p></div></div><div class="table-wrap"><table><thead><tr><th>Type</th><th>Ledger table</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($bonusTypes as $id => [$name, $table]): $exists = app_table_exists($table); ?><tr><td><strong><?= admin_h($name) ?></strong><br><small style="color:#64748b">Type <?= $id ?></small></td><td><code><?= admin_h($table) ?></code></td><td><span class="pill <?= $exists ? 'success' : 'danger' ?>"><?= $exists ? 'Available' : 'Missing' ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
</div>
<style>@media(max-width:900px){.pro-content>.grid[style*="grid-template-columns"]{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
