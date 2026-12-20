<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
if (!app_setting_bool('bonus_enabled', true)) {
    app_api_send(null, 12, 'Betting rebate is temporarily disabled', 200, 12);
}
$userId = (int)$user['id'];
try {
    $conn->begin_transaction();
    $wallet = $conn->prepare('SELECT motta,rebet FROM shonu_kaichila WHERE balakedara=? LIMIT 1 FOR UPDATE');
    if (!$wallet) throw new RuntimeException('Rebate wallet lock unavailable');
    $wallet->bind_param('i', $userId);
    if (!$wallet->execute()) throw new RuntimeException('Rebate wallet lock failed');
    $balance = 0.0;
    $turnover = 0.0;
    $wallet->bind_result($balance, $turnover);
    $found = $wallet->fetch();
    $wallet->close();
    if (!$found) throw new RuntimeException('Wallet not found');
    if ((float)$turnover < 100) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Minimum rebate turnover is 100', 200, 502);
    }

    $level = 0;
    $vip = $conn->prepare('SELECT lvl FROM vip WHERE userid=? LIMIT 1');
    if ($vip) {
        $vip->bind_param('i', $userId);
        $vip->execute();
        $vip->bind_result($level);
        $vip->fetch();
        $vip->close();
    }
    $level = max(0, (int)$level);
    $rate = $level >= 10 ? 0.30 : ($level >= 9 ? 0.20 : ($level >= 6 ? 0.15 : ($level >= 3 ? 0.10 : 0.05)));
    $rebate = round((float)$turnover * $rate / 100, 2);
    if ($rebate <= 0) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'No rebate is available', 200, 502);
    }

    $update = $conn->prepare('UPDATE shonu_kaichila SET motta=motta+?,rebet=0 WHERE balakedara=?');
    if (!$update) throw new RuntimeException('Rebate wallet update unavailable');
    $update->bind_param('di', $rebate, $userId);
    if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('Rebate wallet update failed');
    $update->close();
    $label = 'LVLCOMM' . $level;
    $now = date('Y-m-d H:i:s');
    $record = $conn->prepare('INSERT INTO rebetrec(user_id,rebet,lvl,motta,rate,created_at) VALUES (?,?,?,?,?,?)');
    if (!$record) throw new RuntimeException('Rebate record unavailable');
    $record->bind_param('idsdds', $userId, $turnover, $label, $rebate, $rate, $now);
    if (!$record->execute() || $record->affected_rows !== 1) throw new RuntimeException('Rebate record failed');
    $record->close();
    $conn->commit();
    app_api_send(['rebateAmount'=>$rebate], 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[bet_rebate] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to apply betting rebate', 503, 8);
}

