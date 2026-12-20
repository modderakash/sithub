<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['codeType','pageNo','pageSize']);
$pageNo = max(1, min(100000, (int)$body['pageNo']));
$pageSize = max(1, min(50, (int)$body['pageSize']));
$offset = ($pageNo - 1) * $pageSize;
$userId = (int)$user['id'];
$total = 0;
$stmt = $conn->prepare('SELECT COUNT(*) FROM rebetrec WHERE user_id=?');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
}
$list = [];
$stmt = $conn->prepare("SELECT rebet,motta,rate,created_at FROM rebetrec WHERE user_id=? ORDER BY created_at DESC LIMIT {$pageSize} OFFSET {$offset}");
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $volume = $amount = $rate = 0.0;
    $at = '';
    $stmt->bind_result($volume, $amount, $rate, $at);
    while ($stmt->fetch()) $list[] = ['codeType'=>(int)$body['codeType'],'addTime'=>$at,'washVolume'=>(float)$volume,'washRate'=>(float)$rate,'rebateAmount'=>(float)$amount];
    $stmt->close();
}
app_api_send(['list'=>$list,'pageNo'=>$pageNo,'pageSize'=>$pageSize,'totalPage'=>(int)ceil((int)$total/$pageSize),'totalCount'=>(int)$total], 0, 'Succeed', 200, 0);

