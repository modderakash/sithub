<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('2');
}
$action = isset($_POST['app']) ? 'approve' : (isset($_POST['rej']) ? 'reject' : '');
$depositId = (int)($_POST['sid'] ?? 0);
if ($depositId < 1 || $action === '') {
    http_response_code(422);
    exit('2');
}
try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('SELECT balakedara,motta,sthiti FROM thevani WHERE shonu=? FOR UPDATE');
    if (!$stmt) throw new RuntimeException('Deposit lookup is unavailable.');
    $stmt->bind_param('i', $depositId);
    $stmt->execute();
    $userId = null; $amount = null; $state = null;
    $stmt->bind_result($userId, $amount, $state);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found || (int)$state !== 0) throw new RuntimeException('Deposit was not found or already processed.');
    $userId = (int)$userId;
    $amount = round((float)$amount, 4);
    if ($amount <= 0) throw new RuntimeException('Deposit amount is invalid.');

    if ($action === 'approve') {
        $wallet = $conn->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
        if (!$wallet) throw new RuntimeException('Wallet credit is unavailable.');
        $wallet->bind_param('di', $amount, $userId);
        $wallet->execute();
        $walletChanged = $wallet->affected_rows;
        $wallet->close();
        if ($walletChanged !== 1) throw new RuntimeException('User wallet was not found.');
        $newState = 1;
    } else {
        $newState = 2;
    }
    $stmt = $conn->prepare('UPDATE thevani SET sthiti=? WHERE shonu=? AND sthiti=0');
    if (!$stmt) throw new RuntimeException('Deposit update is unavailable.');
    $stmt->bind_param('ii', $newState, $depositId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) throw new RuntimeException('Deposit changed before completion.');
    $conn->commit();
    app_install_schema($conn);
    $admin = (string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator');
    app_audit($admin, 'legacy.deposit.' . $action, 'deposit', (string)$depositId, ['user_id'=>$userId, 'amount'=>$amount]);
    echo '1~' . $depositId;
} catch (Throwable $error) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('[admin admin_deposit_req] ' . $error->getMessage());
    http_response_code(500);
    echo '2';
}
