<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$rewardList = [];
$result = $conn->query('SELECT amount FROM app_spin_prizes WHERE enabled=1 AND first_spin=0 ORDER BY sort_order,id');
while ($result && ($row = $result->fetch_assoc())) {
    $rewardList[] = ['rewardType'=>1,'rewardSetting'=>number_format((float)$row['amount'],2,'.',''),'prizePicturesUrl'=>''];
}
$taskList = [];
foreach ([[500,1],[1000,2],[2000,3],[5000,4],[10000,6],[50000,8],[100000,11]] as $tier) {
    $taskList[] = ['taskType'=>2,'targetAmount'=>(float)$tier[0],'rotateNum'=>(int)$tier[1]];
}
app_api_send(['rewardList'=>$rewardList,'taskList'=>$taskList,'vipRating'=>'0,1,2,3,4,5,6,7,8,9,10','memberGroup'=>'-1,0,1','bindingType'=>1], 0, 'Succeed', 200, 0);

