<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['vipLevel']);
$level = app_reward_task_id($body['vipLevel'], 1, 10);
if ($level === 0) app_api_send([], 0, 'Succeed', 200, 0);

$userId = (int)$user['id'];
$vipProgress = app_vip_get_progress($conn, $userId);
$actualLevel = (int)$vipProgress['level'];
$eligible = (int)$actualLevel >= $level;
$claimed = [1=>false,2=>false];
$stmt = $conn->prepare("SELECT type FROM viprec WHERE user_id=? AND lvl=? AND (type=1 OR (type=2 AND created_at>=DATE_FORMAT(NOW(),'%Y-%m-01 00:00:00'))) GROUP BY type");
if ($stmt) {
    $stmt->bind_param('ii', $userId, $level);
    $stmt->execute();
    $type = 0;
    $stmt->bind_result($type);
    while ($stmt->fetch()) if (isset($claimed[(int)$type])) $claimed[(int)$type] = true;
    $stmt->close();
}
$levelRewards = [1=>60.0,2=>180.0,3=>690.0,4=>1890.0,5=>6900.0,6=>16900.0,7=>69000.0,8=>169000.0,9=>690000.0,10=>1690000.0];
$monthlyRewards = [1=>30.0,2=>90.0,3=>290.0,4=>890.0,5=>1890.0,6=>6900.0,7=>16900.0,8=>69000.0,9=>169000.0,10=>690000.0];
$data = [
    ['id'=>$level * 10 + 1,'rewardType'=>1,'integral'=>0,'balance'=>$levelRewards[$level],'status'=>($eligible && !$claimed[1]) ? 1 : 2,'rate'=>0.0],
    ['id'=>$level * 10 + 2,'rewardType'=>2,'integral'=>0,'balance'=>$monthlyRewards[$level],'status'=>($eligible && !$claimed[2]) ? 1 : 2,'rate'=>0.0],
];
app_api_send($data, 0, 'Succeed', 200, 0);
