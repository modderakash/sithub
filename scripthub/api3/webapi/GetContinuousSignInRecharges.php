<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$userId = (int)$user['id'];
$days = 0;
$total = 0.0;
$lastAt = null;
$stmt = $conn->prepare('SELECT daysonearth,totalblessings,amen FROM cihne WHERE identity=? ORDER BY dearlord DESC LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($days, $total, $lastAt);
    $stmt->fetch();
    $stmt->close();
}
if ($lastAt && date('Y-m-d', strtotime((string)$lastAt)) < date('Y-m-d', strtotime('-1 day'))) $days = 0;
$required = [1=>300.0,2=>1000.0,3=>3000.0,4=>8000.0,5=>20000.0,6=>80000.0,7=>200000.0];
$bonus = [1=>7.0,2=>20.0,3=>100.0,4=>200.0,5=>450.0,6=>2400.0,7=>6400.0];
$list = [];
foreach ($required as $day => $amount) $list[] = ['rechargesID'=>$day,'amount'=>$amount,'day'=>$day,'bouns'=>$bonus[$day],'isReceive'=>(int)$days >= $day ? 1 : 0];
app_api_send(['signIn'=>['signCount'=>(int)$days,'isCycle'=>(int)$days,'signInSum'=>(float)$total],'signInRechargesList'=>$list], 0, 'Succeed', 200, 0);

