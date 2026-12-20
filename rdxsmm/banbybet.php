<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

function mixed_bet_rows(mysqli $conn): array
{
    $tables = ['bajikattuttate_zehn','bajikattuttate','bajikattuttate_drei','bajikattuttate_funf','bajikattuttate_trx','bajikattuttate_trx3','bajikattuttate_trx5','bajikattuttate_trx10'];
    $parts = [];
    foreach ($tables as $table) {
        if (app_table_exists($table)) $parts[] = "SELECT byabaharkarta, kalaparichaya, ojana FROM `{$table}`";
    }
    if (!$parts) return [];
    $sql = 'SELECT byabaharkarta, kalaparichaya, COUNT(DISTINCT ojana) AS bet_type_count FROM (' . implode(' UNION ALL ', $parts) . ') AS all_bets GROUP BY byabaharkarta, kalaparichaya HAVING bet_type_count > 1 ORDER BY kalaparichaya DESC LIMIT 500';
    $result = $conn->query($sql);
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

$rows = mixed_bet_rows($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $userId = trim((string)($_POST['user_id'] ?? ''));
    $period = trim((string)($_POST['period'] ?? ''));
    if ($userId === '' || $period === '') {
        admin_flash('error', 'User and period are required.');
    } elseif (!app_table_exists('banned_users')) {
        admin_flash('error', 'The banned_users table does not exist.');
    } else {
        $reason = 'Placed bets on multiple types in the same period (Period: ' . $period . ')';
        $exists = false;
        $check = $conn->prepare('SELECT id FROM banned_users WHERE user_id = ? LIMIT 1');
        if ($check) {
            $check->bind_param('s', $userId);
            $check->execute();
            $check->store_result();
            $exists = $check->num_rows > 0;
            $check->close();
        }
        if ($exists) {
            admin_flash('error', 'This user is already in the banned-user list.');
        } else {
            $stmt = $conn->prepare('INSERT INTO banned_users (user_id, reason) VALUES (?, ?)');
            if ($stmt) {
                $stmt->bind_param('ss', $userId, $reason);
                $stmt->execute();
                $ok = $stmt->affected_rows > 0;
                $stmt->close();
                if ($ok) {
                    $disable = $conn->prepare('UPDATE shonu_subjects SET status = 0 WHERE id = ?');
                    if ($disable) { $disable->bind_param('s', $userId); $disable->execute(); $disable->close(); }
                    admin_audit('user_banned_mixed_bet', 'user', $userId, ['period' => $period]);
                    admin_flash('success', 'User was added to the banned list and disabled.');
                } else admin_flash('error', 'Unable to ban the selected user.');
            } else admin_flash('error', 'Unable to prepare the ban action.');
        }
    }
    header('Location: banbybet.php');
    exit;
}

admin_page_header('Mixed Bet Review', 'banned');
?>
<div class="hero-strip">
  <div class="card hero-card"><h2>Investigate suspicious mixed-bet patterns</h2><p>The scanner consolidates available bet tables and highlights accounts with multiple distinct bet types in one period. No account is banned automatically just by loading this page.</p></div>
  <div class="card live-mini"><h3>Review queue</h3><div class="live-stat"><strong><?= number_format(count($rows)) ?></strong><span>Detected records</span></div></div>
</div>
<div class="card panel"><div class="panel-head"><div><h2>Flagged user-period records</h2><p>Review the evidence before applying a ban.</p></div><span class="badge">Up to 500 recent flags</span></div>
<div class="table-wrap"><table><thead><tr><th>User ID</th><th>Period</th><th>Distinct bet types</th><th>Action</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">No mixed-bet records detected in available tables.</td></tr><?php endif; ?>
<?php foreach ($rows as $row): ?><tr><td><?= admin_h($row['byabaharkarta']) ?></td><td><?= admin_h($row['kalaparichaya']) ?></td><td><span class="pill warning"><?= (int)$row['bet_type_count'] ?> types</span></td><td><form method="post" onsubmit="return confirm('Ban and disable this user?')"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= admin_h($row['byabaharkarta']) ?>"><input type="hidden" name="period" value="<?= admin_h($row['kalaparichaya']) ?>"><button class="btn danger" type="submit"><i class="fa-solid fa-ban"></i> Ban user</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php admin_page_footer(); ?>
