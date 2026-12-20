<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['codeType']);
$userId = (int)$user['id'];
$turnover = 0.0;
$stmt = $conn->prepare('SELECT COALESCE(rebet,0) FROM shonu_kaichila WHERE balakedara=? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($turnover);
    $stmt->fetch();
    $stmt->close();
}
$level = 0;
$stmt = $conn->prepare('SELECT lvl FROM vip WHERE userid=? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($level);
    $stmt->fetch();
    $stmt->close();
}
$level = max(0, (int)$level);
$rate = $level >= 10 ? 0.30 : ($level >= 9 ? 0.20 : ($level >= 6 ? 0.15 : ($level >= 3 ? 0.10 : 0.05)));
$dayRebate = 0.0;
$totalRebate = 0.0;
$stmt = $conn->prepare('SELECT COALESCE(SUM(CASE WHEN DATE(created_at)=CURDATE() THEN motta ELSE 0 END),0),COALESCE(SUM(motta),0) FROM rebetrec WHERE user_id=?');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($dayRebate, $totalRebate);
    $stmt->fetch();
    $stmt->close();
}
$washList = [];
$stmt = $conn->prepare('SELECT rebet,motta,rate FROM rebetrec WHERE user_id=? ORDER BY created_at DESC LIMIT 3');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $volume = $amount = $recordRate = 0.0;
    $stmt->bind_result($volume, $amount, $recordRate);
    while ($stmt->fetch()) $washList[] = ['washVolume'=>(float)$volume,'washRate'=>(float)$recordRate,'rebateAmount'=>(float)$amount];
    $stmt->close();
}
app_api_send([
    'codeWashAmount'=>round((float)$turnover,2), 'dayRebate'=>round((float)$dayRebate,2),
    'totalRebate'=>round((float)$totalRebate,2), 'washRate'=>$rate,
    'washList'=>$washList ?: null,
], 0, 'Succeed', 200, 0);

