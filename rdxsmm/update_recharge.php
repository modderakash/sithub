<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
$userId = (int)($_POST['userid'] ?? 0);
$totalText = trim((string)($_POST['total_recharge'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $userId < 1 || !preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/', $totalText)) {
    http_response_code(422);
    exit('Invalid recharge update.');
}
try {
    app_install_schema($conn);
    if (!app_column_exists('shonu_kaichila', 'total_recharge')) {
        throw new RuntimeException('The total_recharge column is not installed.');
    }
    $total = round((float)$totalText, 2);
    $stmt = $conn->prepare('UPDATE shonu_kaichila SET total_recharge=? WHERE balakedara=?');
    if (!$stmt) throw new RuntimeException('Recharge total update is unavailable.');
    $stmt->bind_param('di', $total, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) throw new RuntimeException('User was not found or total was unchanged.');
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'user.recharge_total.set', 'user', (string)$userId, ['total_recharge'=>$total]);
    echo 'Total recharge updated successfully.';
} catch (Throwable $error) {
    error_log('[admin update_recharge] ' . $error->getMessage());
    http_response_code(409);
    echo 'Recharge total was not updated.';
}
