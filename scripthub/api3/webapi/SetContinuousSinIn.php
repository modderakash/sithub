<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
if (!app_setting_bool('bonus_enabled', true)) {
    app_api_send(null, 12, 'Daily sign-in is temporarily disabled', 200, 12);
}
$userId = (int)$user['id'];
$requiredDeposit = [1=>300.0,2=>1000.0,3=>3000.0,4=>8000.0,5=>20000.0,6=>80000.0,7=>200000.0];
$rewards = [1=>7.0,2=>20.0,3=>100.0,4=>200.0,5=>450.0,6=>2400.0,7=>6400.0];
try {
    $conn->begin_transaction();
    app_reward_lock_wallet($conn, $userId);

    $today = $conn->prepare('SELECT dearlord FROM cihne WHERE identity=? AND DATE(amen)=CURDATE() LIMIT 1 FOR UPDATE');
    if (!$today) throw new RuntimeException('Sign-in lookup unavailable');
    $today->bind_param('i', $userId);
    if (!$today->execute()) throw new RuntimeException('Sign-in lookup failed');
    $todayId = 0;
    $today->bind_result($todayId);
    $receivedToday = $today->fetch();
    $today->close();
    if ($receivedToday) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Received Today', 200, 501);
    }

    $last = $conn->prepare('SELECT daysonearth,totalblessings,amen FROM cihne WHERE identity=? ORDER BY dearlord DESC LIMIT 1 FOR UPDATE');
    if (!$last) throw new RuntimeException('Sign-in history unavailable');
    $last->bind_param('i', $userId);
    if (!$last->execute()) throw new RuntimeException('Sign-in history failed');
    $lastDay = 0;
    $lastTotal = 0.0;
    $lastAt = null;
    $last->bind_result($lastDay, $lastTotal, $lastAt);
    $hasLast = $last->fetch();
    $last->close();
    $continued = $hasLast && date('Y-m-d', strtotime((string)$lastAt)) === date('Y-m-d', strtotime('-1 day'));
    $day = $continued ? ((int)$lastDay % 7) + 1 : 1;

    $deposit = $conn->prepare('SELECT COALESCE(SUM(motta),0) FROM thevani WHERE balakedara=? AND sthiti=1');
    if (!$deposit) throw new RuntimeException('Recharge lookup unavailable');
    $deposit->bind_param('i', $userId);
    if (!$deposit->execute()) throw new RuntimeException('Recharge lookup failed');
    $totalDeposit = 0.0;
    $deposit->bind_result($totalDeposit);
    $deposit->fetch();
    $deposit->close();
    if ((float)$totalDeposit < $requiredDeposit[$day]) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'The recharge amount is not up to the standard', 200, 502);
    }

    $reward = $rewards[$day];
    $totalBlessings = $continued ? (float)$lastTotal + $reward : $reward;
    $now = date('Y-m-d H:i:s');
    $insert = $conn->prepare('INSERT INTO cihne(identity,daysonearth,todayblessings,totalblessings,amen) VALUES (?,?,?,?,?)');
    if (!$insert) throw new RuntimeException('Sign-in insert unavailable');
    $insert->bind_param('iidds', $userId, $day, $reward, $totalBlessings, $now);
    if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('Sign-in insert failed');
    $insert->close();
    app_reward_credit_wallet($conn, $userId, $reward);
    $conn->commit();
    app_api_send(['day'=>$day,'reward'=>$reward,'totalReward'=>$totalBlessings], 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[daily_signin] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to apply daily sign-in', 503, 8);
}

