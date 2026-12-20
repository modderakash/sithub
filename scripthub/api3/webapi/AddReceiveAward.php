<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['rewardType','vipLevel']);
if (!app_setting_bool('bonus_enabled', true)) {
    app_api_send(null, 12, 'VIP rewards are temporarily disabled', 200, 12);
}

$rewardType = app_reward_task_id($body['rewardType'], 1, 2);
$level = app_reward_task_id($body['vipLevel'], 1, 10);
if ($rewardType === 0 || $level === 0) {
    app_api_send(null, 7, 'Invalid VIP reward', 200, 6);
}
$levelRewards = [1=>60.0,2=>180.0,3=>690.0,4=>1890.0,5=>6900.0,6=>16900.0,7=>69000.0,8=>169000.0,9=>690000.0,10=>1690000.0];
$monthlyRewards = [1=>30.0,2=>90.0,3=>290.0,4=>890.0,5=>1890.0,6=>6900.0,7=>16900.0,8=>69000.0,9=>169000.0,10=>690000.0];
$amount = $rewardType === 1 ? $levelRewards[$level] : $monthlyRewards[$level];
$userId = (int)$user['id'];

try {
    // Reconcile all accepted SaaS bets before locking the reward claim. The
    // helper is idempotent, so refreshing or retrying cannot duplicate EXP.
    app_vip_get_progress($conn, $userId);
    $conn->begin_transaction();
    app_reward_lock_wallet($conn, $userId);

    $vip = $conn->prepare('SELECT lvl FROM vip WHERE userid=? LIMIT 1 FOR UPDATE');
    if (!$vip) throw new RuntimeException('VIP lookup unavailable');
    $vip->bind_param('i', $userId);
    if (!$vip->execute()) throw new RuntimeException('VIP lookup failed');
    $actualLevel = 0;
    $vip->bind_result($actualLevel);
    $found = $vip->fetch();
    $vip->close();
    if (!$found || (int)$actualLevel < $level) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'VIP level requirement is not met', 200, 904);
    }

    $sql = $rewardType === 2
        ? 'SELECT id FROM viprec WHERE user_id=? AND type=? AND lvl=? AND created_at>=DATE_FORMAT(NOW(),\'%Y-%m-01 00:00:00\') LIMIT 1'
        : 'SELECT id FROM viprec WHERE user_id=? AND type=? AND lvl=? LIMIT 1';
    $claim = $conn->prepare($sql);
    if (!$claim) throw new RuntimeException('VIP claim lookup unavailable');
    $claim->bind_param('iii', $userId, $rewardType, $level);
    if (!$claim->execute()) throw new RuntimeException('VIP claim lookup failed');
    $claimId = 0;
    $claim->bind_result($claimId);
    $alreadyClaimed = $claim->fetch();
    $claim->close();
    if ($alreadyClaimed) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Reward already received', 200, 501);
    }

    $now = date('Y-m-d H:i:s');
    $insert = $conn->prepare('INSERT INTO viprec(user_id,type,motta,created_at,lvl) VALUES (?,?,?,?,?)');
    if (!$insert) throw new RuntimeException('VIP claim insert unavailable');
    $insert->bind_param('iidsi', $userId, $rewardType, $amount, $now, $level);
    if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('VIP claim insert failed');
    $insert->close();
    app_reward_credit_wallet($conn, $userId, $amount);
    $conn->commit();
    app_api_send(['integral'=>0,'balance'=>$amount], 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[vip_reward] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to apply VIP reward', 503, 8);
}
