<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['pageNo','pageSize']);
$pageNo = max(1, min(100000, (int)$body['pageNo']));
$pageSize = max(1, min(50, (int)$body['pageSize']));
$offset = ($pageNo - 1) * $pageSize;
$userId = (int)$user['id'];
$total = 0;
$stmt = $conn->prepare('SELECT COUNT(*) FROM cihne WHERE identity=?');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
}
$list = [];
$stmt = $conn->prepare("SELECT daysonearth,todayblessings,totalblessings,amen FROM cihne WHERE identity=? ORDER BY dearlord DESC LIMIT {$pageSize} OFFSET {$offset}");
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $days = 0;
    $today = $sum = 0.0;
    $at = '';
    $stmt->bind_result($days, $today, $sum, $at);
    while ($stmt->fetch()) $list[] = ['continuousDayContinue'=>(int)$days,'markDayTime'=>$at,'amount'=>(float)$today,'totalAmount'=>(float)$sum];
    $stmt->close();
}
app_api_send(['list'=>$list,'pageNo'=>$pageNo,'pageSize'=>$pageSize,'totalPage'=>(int)ceil((int)$total/$pageSize),'totalCount'=>(int)$total], 0, 'Succeed', 200, 0);

