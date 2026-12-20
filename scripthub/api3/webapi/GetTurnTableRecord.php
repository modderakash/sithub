<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['pageNo']);
$pageNo = max(1, min(100000, (int)$body['pageNo']));
$pageSize = max(1, min(50, (int)($body['pageSize'] ?? 10)));
$offset = ($pageNo - 1) * $pageSize;
$userId = (int)$user['id'];
$total = 0;
$count = $conn->prepare('SELECT COUNT(*) FROM app_turntable_draws WHERE user_id=?');
if ($count) {
    $count->bind_param('i', $userId);
    $count->execute();
    $count->bind_result($total);
    $count->fetch();
    $count->close();
}
$list = [];
$query = $conn->prepare("SELECT prize_label,prize_amount,created_at FROM app_turntable_draws WHERE user_id=? ORDER BY id DESC LIMIT {$pageSize} OFFSET {$offset}");
if ($query) {
    $query->bind_param('i', $userId);
    $query->execute();
    $label = '';
    $amount = 0.0;
    $time = '';
    $query->bind_result($label, $amount, $time);
    while ($query->fetch()) $list[] = ['drawTime'=>$time,'rewardType'=>1,'rewardAmount'=>(float)$amount,'rewardSetting'=>number_format((float)$amount,2,'.',''),'prizeLabel'=>$label];
    $query->close();
}
app_api_send(['list'=>$list,'pageNo'=>$pageNo,'pageSize'=>$pageSize,'totalPage'=>(int)ceil((int)$total/$pageSize),'totalCount'=>(int)$total], 0, 'Succeed', 200, 0);
