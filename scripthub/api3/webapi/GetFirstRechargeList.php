<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$userId = (int)$user['id'];
$firstAmount = 0.0;
$stmt = $conn->prepare('SELECT motta FROM thevani WHERE balakedara=? AND sthiti=1 ORDER BY shonu ASC LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($firstAmount);
    $stmt->fetch();
    $stmt->close();
}
$claimed = false;
$stmt = $conn->prepare('SELECT id FROM egrahcer_sonub WHERE dr=? AND status=1 LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $claimId = 0;
    $stmt->bind_result($claimId);
    $claimed = (bool)$stmt->fetch();
    $stmt->close();
}
$tiers = [
    [8,10000.0,200000.0,9],[7,5000.0,100000.0,8],[6,2000.0,30000.0,7],[5,600.0,10000.0,6],
    [4,300.0,3000.0,5],[3,150.0,1000.0,4],[1,60.0,300.0,2],[2,20.0,100.0,1],
];
$data = [];
$now = date('Y-m-d H:i:s');
foreach ($tiers as [$id,$reward,$required,$order]) {
    $data[] = ['id'=>$id,'rewardAmount'=>$reward,'rechargeAmount'=>$required,'order'=>$order,'state'=>1,
        'createTime'=>$now,'lastUpdateTime'=>$now,'canReceive'=>(float)$firstAmount >= $required && !$claimed,'isFinshed'=>$claimed];
}
app_api_send($data, 0, 'Succeed', 200, 0);

