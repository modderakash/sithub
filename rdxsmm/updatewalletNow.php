<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
$userId = (int)($_POST['editid'] ?? 0);
$amountText = trim((string)($_POST['amount'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $userId < 1 || !preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,4})?$/', $amountText)) {
    http_response_code(422);
    exit('0');
}
try {
    $amount = round((float)$amountText, 4);
    $stmt = $conn->prepare('UPDATE shonu_kaichila SET motta=? WHERE balakedara=?');
    if (!$stmt) throw new RuntimeException('Wallet update is unavailable.');
    $stmt->bind_param('di', $amount, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) throw new RuntimeException('Wallet was not changed.');
    app_install_schema($conn);
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'wallet.balance.set', 'user', (string)$userId, ['balance'=>$amount]);
    echo '1';
} catch (Throwable $error) {
    error_log('[admin updatewalletNow] ' . $error->getMessage());
    http_response_code(500);
    echo '0';
}
