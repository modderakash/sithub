<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
if (!app_setting_bool('spin_enabled', true)) {
    app_api_send(null, 12, 'Spin is temporarily disabled', 200, 12);
}
$userId = (int)$user['id'];
try {
    $conn->begin_transaction();
    app_spin_grant_daily($userId);
    $turntable = $conn->prepare('SELECT id,total_spins FROM shonu_turntable WHERE user_id=? LIMIT 1 FOR UPDATE');
    if (!$turntable) throw new RuntimeException('Spin balance unavailable');
    $turntable->bind_param('i', $userId);
    if (!$turntable->execute()) throw new RuntimeException('Spin balance lookup failed');
    $turntableId = 0;
    $spins = 0;
    $turntable->bind_result($turntableId, $spins);
    $found = $turntable->fetch();
    $turntable->close();
    if (!$found) {
        $zero = 0;
        $create = $conn->prepare('INSERT INTO shonu_turntable(user_id,invited_wheel_amount,total_spins) VALUES (?,0,?)');
        if (!$create) throw new RuntimeException('Spin account unavailable');
        $create->bind_param('ii', $userId, $zero);
        if (!$create->execute()) throw new RuntimeException('Spin account creation failed');
        $turntableId = (int)$conn->insert_id;
        $create->close();
        $spins = 0;
    }
    if ((int)$spins < 1) {
        app_reward_rollback($conn);
        app_api_send(['msgCode'=>905,'bindingType'=>null,'rewardType'=>null,'rewardSetting'=>''], 1, 'Your draws have been exhausted', 200, 905);
    }

    $count = $conn->prepare('SELECT COUNT(*) FROM app_turntable_draws WHERE user_id=?');
    if (!$count) throw new RuntimeException('Spin history unavailable');
    $count->bind_param('i', $userId);
    $count->execute();
    $spinCount = 0;
    $count->bind_result($spinCount);
    $count->fetch();
    $count->close();
    $firstSpin = (int)$spinCount === 0;

    $prizes = [];
    $firstFlag = $firstSpin ? 1 : 0;
    $prizeQuery = $conn->prepare('SELECT id,label,amount,weight FROM app_spin_prizes WHERE enabled=1 AND first_spin=? ORDER BY sort_order,id');
    if (!$prizeQuery) throw new RuntimeException('Spin prizes unavailable');
    $prizeQuery->bind_param('i', $firstFlag);
    $prizeQuery->execute();
    $result = $prizeQuery->get_result();
    while ($result && ($row = $result->fetch_assoc())) $prizes[] = $row;
    $prizeQuery->close();
    if (!$prizes && $firstSpin) {
        $firstFlag = 0;
        $prizeQuery = $conn->prepare('SELECT id,label,amount,weight FROM app_spin_prizes WHERE enabled=1 AND first_spin=0 ORDER BY sort_order,id');
        if (!$prizeQuery) throw new RuntimeException('Spin prizes unavailable');
        $prizeQuery->execute();
        $result = $prizeQuery->get_result();
        while ($result && ($row = $result->fetch_assoc())) $prizes[] = $row;
        $prizeQuery->close();
    }
    if (!$prizes) throw new RuntimeException('No spin prizes are configured');
    $totalWeight = 0;
    foreach ($prizes as $prize) $totalWeight += max(1, (int)$prize['weight']);
    $pick = random_int(1, $totalWeight);
    $running = 0;
    $selected = $prizes[0];
    foreach ($prizes as $prize) {
        $running += max(1, (int)$prize['weight']);
        if ($pick <= $running) { $selected = $prize; break; }
    }

    $before = app_reward_lock_wallet($conn, $userId);
    $amount = round((float)$selected['amount'], 2);
    $prizeId = (int)$selected['id'];
    $prizeLabel = (string)$selected['label'];
    $history = $conn->prepare('INSERT INTO app_turntable_draws(user_id,prize_id,prize_label,prize_amount,created_at) VALUES (?,?,?,?,NOW())');
    if (!$history) throw new RuntimeException('Spin record unavailable');
    $history->bind_param('iisd', $userId, $prizeId, $prizeLabel, $amount);
    if (!$history->execute() || $history->affected_rows !== 1) throw new RuntimeException('Spin record failed');
    $history->close();
    $useSpin = $conn->prepare('UPDATE shonu_turntable SET total_spins=total_spins-1 WHERE id=? AND total_spins>0');
    if (!$useSpin) throw new RuntimeException('Spin update unavailable');
    $useSpin->bind_param('i', $turntableId);
    if (!$useSpin->execute() || $useSpin->affected_rows !== 1) throw new RuntimeException('Spin balance changed');
    $useSpin->close();
    app_reward_credit_wallet($conn, $userId, $amount);
    if ($amount > 0) {
        $after = round($before + $amount, 2);
        $transfer = $conn->prepare('INSERT INTO app_spin_transfers(user_id,amount,balance_before,balance_after,created_at) VALUES (?,?,?,?,NOW())');
        if (!$transfer) throw new RuntimeException('Spin ledger unavailable');
        $transfer->bind_param('iddd', $userId, $amount, $before, $after);
        if (!$transfer->execute()) throw new RuntimeException('Spin ledger failed');
        $transfer->close();
    }
    $conn->commit();
    app_api_send([
        'msgCode'=>200,'bindingType'=>1,'rewardType'=>1,
        'rewardSetting'=>number_format($amount,2,'.',''),'prizeLabel'=>$prizeLabel,
        'sumRotateNum'=>(int)$spins,'surplusRotateNum'=>(int)$spins-1,
    ], 0, 'Succeed', 200, 200);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[turntable_draw] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to complete spin', 503, 8);
}
