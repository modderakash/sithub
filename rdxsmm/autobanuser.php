<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$duplicates = [];
if (app_table_exists('shonu_subjects')) {
    $sql = "SELECT ishonup, COUNT(*) AS account_count, GROUP_CONCAT(id ORDER BY id SEPARATOR ', ') AS user_ids FROM shonu_subjects WHERE ishonup IS NOT NULL AND TRIM(ishonup) <> '' GROUP BY ishonup HAVING COUNT(*) > 1 ORDER BY account_count DESC, ishonup ASC";
    $result = $conn->query($sql);
    if ($result) while ($row = $result->fetch_assoc()) $duplicates[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $ip = trim((string)($_POST['ip'] ?? ''));
    $action = (string)($_POST['action'] ?? '');
    if ($ip === '' || !in_array($action, ['disable_ip', 'enable_ip'], true)) {
        admin_flash('error', 'Invalid duplicate-IP action.');
    } else {
        $status = $action === 'disable_ip' ? 0 : 1;
        $stmt = $conn->prepare('UPDATE shonu_subjects SET status = ? WHERE ishonup = ?');
        if ($stmt) {
            $stmt->bind_param('is', $status, $ip);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();
            admin_audit($action, 'ip_group', $ip, ['affected' => $affected]);
            admin_flash('success', ($status ? 'Enabled ' : 'Disabled ') . $affected . ' account(s) for the selected IP group.');
        } else {
            admin_flash('error', 'Unable to update users for this IP.');
        }
    }
    header('Location: autobanuser.php');
    exit;
}

admin_page_header('Duplicate IP Review', 'sameip');
?>
<div class="hero-strip">
  <div class="card hero-card"><h2>Review shared-IP account groups before taking action</h2><p>This page no longer disables users just by opening it. Review each duplicate IP group and explicitly choose an action, with an audit trail for every change.</p></div>
  <div class="card live-mini"><h3>Duplicate IP groups</h3><div class="live-stat"><strong><?= number_format(count($duplicates)) ?></strong><span>Need review</span></div></div>
</div>
<div class="card panel">
  <div class="panel-head"><div><h2>Detected duplicate IPs</h2><p>Accounts are grouped using the existing <code>ishonup</code> field.</p></div><span class="badge">Manual review</span></div>
  <div class="table-wrap"><table><thead><tr><th>IP address</th><th>Accounts</th><th>User IDs</th><th>Actions</th></tr></thead><tbody>
  <?php if (!$duplicates): ?><tr><td colspan="4" class="empty">No duplicate IP groups found.</td></tr><?php endif; ?>
  <?php foreach ($duplicates as $row): ?>
    <tr><td><code><?= admin_h($row['ishonup']) ?></code></td><td><?= (int)$row['account_count'] ?></td><td><?= admin_h($row['user_ids']) ?></td><td><div class="actions">
      <form method="post" onsubmit="return confirm('Disable all accounts using this IP?')"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="disable_ip"><input type="hidden" name="ip" value="<?= admin_h($row['ishonup']) ?>"><button class="btn danger" type="submit"><i class="fa-solid fa-ban"></i> Disable group</button></form>
      <form method="post"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="enable_ip"><input type="hidden" name="ip" value="<?= admin_h($row['ishonup']) ?>"><button class="btn secondary" type="submit"><i class="fa-solid fa-check"></i> Enable group</button></form>
    </div></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php admin_page_footer(); ?>
