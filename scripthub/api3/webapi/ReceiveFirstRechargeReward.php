<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['taskId']);
if (!app_setting_bool('bonus_enabled', true)) {
    app_api_send(null, 12, 'Recharge rewards are temporarily disabled', 200, 12);
}
$taskId = app_reward_task_id($body['taskId'], 1, 8);
if ($taskId === 0) app_api_send(null, 7, 'Invalid reward tier', 200, 6);
$tiers = [
    1=>['deposit'=>300.0,'reward'=>60.0], 2=>['deposit'=>100.0,'reward'=>20.0],
    3=>['deposit'=>1000.0,'reward'=>150.0], 4=>['deposit'=>3000.0,'reward'=>300.0],
    5=>['deposit'=>10000.0,'reward'=>600.0], 6=>['deposit'=>30000.0,'reward'=>2000.0],
    7=>['deposit'=>100000.0,'reward'=>5000.0], 8=>['deposit'=>200000.0,'reward'=>10000.0],
];
$userId = (int)$user['id'];
$tier = $tiers[$taskId];
try {
    $conn->begin_transaction();
    app_reward_lock_wallet($conn, $userId);
    $claim = $conn->prepare('SELECT id FROM egrahcer_sonub WHERE dr=? AND status=1 LIMIT 1');
    if (!$claim) throw new RuntimeException('Recharge reward lookup unavailable');
    $claim->bind_param('i', $userId);
    if (!$claim->execute()) throw new RuntimeException('Recharge reward lookup failed');
    $claimId = 0;
    $claim->bind_result($claimId);
    $alreadyClaimed = $claim->fetch();
    $claim->close();
    if ($alreadyClaimed) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'First recharge reward already received', 200, 501);
    }

    $deposit = $conn->prepare('SELECT motta FROM thevani WHERE balakedara=? AND sthiti=1 ORDER BY shonu ASC LIMIT 1 FOR UPDATE');
    if (!$deposit) throw new RuntimeException('First recharge lookup unavailable');
    $deposit->bind_param('i', $userId);
    if (!$deposit->execute()) throw new RuntimeException('First recharge lookup failed');
    $firstAmount = 0.0;
    $deposit->bind_result($firstAmount);
    $hasDeposit = $deposit->fetch();
    $deposit->close();
    if (!$hasDeposit || (float)$firstAmount < $tier['deposit']) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'The first recharge amount is below this reward tier', 200, 502);
    }

    $now = date('Y-m-d H:i:s');
    $status = 1;
    $insert = $conn->prepare('INSERT INTO egrahcer_sonub(dr,sturgis,status,time) VALUES (?,?,?,?)');
    if (!$insert) throw new RuntimeException('Recharge reward insert unavailable');
    $insert->bind_param('iiis', $userId, $taskId, $status, $now);
    if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('Recharge reward insert failed');
    $insert->close();
    app_reward_credit_wallet($conn, $userId, (float)$tier['reward']);
    $conn->commit();
    app_api_send(null, 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[first_recharge_reward] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to apply recharge reward', 503, 8);
}

