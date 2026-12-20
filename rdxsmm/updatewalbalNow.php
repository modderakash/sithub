<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
$userId = (int)($_POST['editid'] ?? 0);
$amountText = trim((string)($_POST['amount'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $userId < 1 || !preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/', $amountText) || (float)$amountText <= 0) {
    http_response_code(422);
    exit('0');
}
try {
    $amount = round((float)$amountText, 2);
    $conn->begin_transaction();
    $salary = $conn->prepare('SELECT status FROM dailysalary WHERE userid=? FOR UPDATE');
    if (!$salary) throw new RuntimeException('Salary record is unavailable.');
    $salary->bind_param('i', $userId);
    $salary->execute();
    $status = null;
    $salary->bind_result($status);
    $found = $salary->fetch();
    $salary->close();
    if (!$found || (int)$status === 1) throw new RuntimeException('Salary was already processed or not found.');
    $wallet = $conn->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
    if (!$wallet) throw new RuntimeException('Wallet update is unavailable.');
    $wallet->bind_param('di', $amount, $userId);
    $wallet->execute();
    $walletChanged = $wallet->affected_rows;
    $wallet->close();
    if ($walletChanged !== 1) throw new RuntimeException('User wallet was not found.');
    $salary = $conn->prepare('UPDATE dailysalary SET status=1 WHERE userid=? AND status<>1');
    $salary->bind_param('i', $userId);
    $salary->execute();
    $salaryChanged = $salary->affected_rows;
    $salary->close();
    if ($salaryChanged !== 1) throw new RuntimeException('Salary status changed before completion.');
    $conn->commit();
    app_install_schema($conn);
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'salary.wallet.credited', 'user', (string)$userId, ['amount'=>$amount]);
    echo '1';
} catch (Throwable $error) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('[admin updatewalbalNow] ' . $error->getMessage());
    http_response_code(500);
    echo '0';
}
