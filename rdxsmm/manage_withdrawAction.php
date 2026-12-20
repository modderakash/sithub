<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('0');
}
$type = (string)($_POST['type'] ?? '');
$withdrawalId = (int)($_POST['id'] ?? 0);
$remark = trim((string)($_POST['remark'] ?? ''));
if ($withdrawalId < 1 || !in_array($type, ['accept', 'reject'], true) || strlen($remark) > 255) {
    http_response_code(422);
    exit('0');
}
try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('SELECT balakedara,motta,sthiti,dharavahi FROM hintegedukolli WHERE shonu=? FOR UPDATE');
    if (!$stmt) throw new RuntimeException('Withdrawal lookup is unavailable.');
    $stmt->bind_param('i', $withdrawalId);
    $stmt->execute();
    $userId = null; $amount = null; $state = null; $serial = null;
    $stmt->bind_result($userId, $amount, $state, $serial);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found || (int)$state !== 0) throw new RuntimeException('Withdrawal was not found or already processed.');
    $userId = (int)$userId;
    $amount = round((float)$amount, 4);
    if ($type === 'reject') {
        $wallet = $conn->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
        if (!$wallet) throw new RuntimeException('Wallet refund is unavailable.');
        $wallet->bind_param('di', $amount, $userId);
        $wallet->execute();
        $walletChanged = $wallet->affected_rows;
        $wallet->close();
        if ($walletChanged !== 1) throw new RuntimeException('User wallet was not found.');
        $newState = 2; $ticket = 'Rejected'; $responseCode = '2';
    } else {
        $newState = 1; $ticket = 'Completed'; $responseCode = '1';
    }
    $stmt = $conn->prepare('UPDATE hintegedukolli SET sthiti=?,tike=?,remarks=?,dinankavannuracisi=NOW() WHERE shonu=? AND sthiti=0');
    if (!$stmt) throw new RuntimeException('Withdrawal update is unavailable.');
    $stmt->bind_param('issi', $newState, $ticket, $remark, $withdrawalId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) throw new RuntimeException('Withdrawal changed before completion.');
    $conn->commit();
    app_install_schema($conn);
    $admin = (string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator');
    app_audit($admin, 'withdrawal.' . $type, 'withdrawal', (string)$withdrawalId, ['user_id'=>$userId, 'amount'=>$amount, 'serial'=>$serial, 'note'=>$remark]);
    echo $responseCode;
} catch (Throwable $error) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('[admin manage_withdrawAction] ' . $error->getMessage());
    http_response_code(500);
    echo '0';
}
