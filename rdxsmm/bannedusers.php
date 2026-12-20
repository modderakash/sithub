<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $userId = trim((string)($_POST['user_id'] ?? ''));
    if ($userId === '') {
        admin_flash('error', 'User ID is required.');
    } else {
        $stmt = $conn->prepare('DELETE FROM banned_users WHERE user_id = ?');
        if ($stmt) {
            $stmt->bind_param('s', $userId);
            $stmt->execute();
            $removed = $stmt->affected_rows;
            $stmt->close();
            if (!empty($_POST['enable_account'])) {
                $enable = $conn->prepare('UPDATE shonu_subjects SET status = 1 WHERE id = ?');
                if ($enable) { $enable->bind_param('s', $userId); $enable->execute(); $enable->close(); }
            }
            admin_audit('user_unbanned', 'user', $userId, ['enabled' => !empty($_POST['enable_account'])]);
            admin_flash($removed > 0 ? 'success' : 'error', $removed > 0 ? 'User removed from the banned list.' : 'User was not found in the banned list.');
        } else admin_flash('error', 'Unable to update the banned-user list.');
    }
    header('Location: bannedusers.php');
    exit;
}

$rows = [];
if (app_table_exists('banned_users')) {
    $result = $conn->query('SELECT id, user_id, reason, created_at FROM banned_users ORDER BY created_at DESC LIMIT 1000');
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
}
admin_page_header('Banned Users', 'banned');
?>
<div class="hero-strip">
  <div class="card hero-card"><h2>Central banned-account register</h2><p>Review ban reasons and timestamps, then remove a ban with an optional account re-enable action. Every admin change is recorded in the audit log.</p></div>
  <div class="card live-mini"><h3>Banned users</h3><div class="live-stat"><strong><?= number_format(count($rows)) ?></strong><span>Loaded records</span></div></div>
</div>
<div class="card panel"><div class="panel-head"><div><h2>Ban register</h2><p>Latest records are shown first.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>User ID</th><th>Reason</th><th>Banned at</th><th>Action</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">No banned users found.</td></tr><?php endif; ?>
<?php foreach ($rows as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><?= admin_h($row['user_id']) ?></td><td><?= admin_h($row['reason']) ?></td><td><?= admin_h($row['created_at']) ?></td><td><form method="post" onsubmit="return confirm('Remove this ban?')"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= admin_h($row['user_id']) ?>"><label style="display:block;font-size:10px;color:#64748b;margin-bottom:7px"><input type="checkbox" name="enable_account" value="1" checked> Re-enable account</label><button class="btn secondary" type="submit"><i class="fa-solid fa-check"></i> Remove ban</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php admin_page_footer(); ?>
