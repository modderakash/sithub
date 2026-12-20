<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$userId = (int)$user['id'];
$ownCode = '';
$stmt = $conn->prepare('SELECT owncode FROM shonu_subjects WHERE id=? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($ownCode);
    $stmt->fetch();
    $stmt->close();
}
$qualifiedPeople = 0;
$totalPeople = 0;
if ($ownCode !== '') {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM shonu_subjects WHERE code=?');
    if ($stmt) {
        $stmt->bind_param('s', $ownCode);
        $stmt->execute();
        $stmt->bind_result($totalPeople);
        $stmt->fetch();
        $stmt->close();
    }
    $stmt = $conn->prepare('SELECT COUNT(*) FROM (SELECT t.balakedara FROM thevani t INNER JOIN shonu_subjects s ON s.id=t.balakedara WHERE s.code=? AND t.sthiti=1 GROUP BY t.balakedara HAVING SUM(t.motta)>=300) qualified_users');
    if ($stmt) {
        $stmt->bind_param('s', $ownCode);
        $stmt->execute();
        $stmt->bind_result($qualifiedPeople);
        $stmt->fetch();
        $stmt->close();
    }
}
$claimed = [];
$stmt = $conn->prepare('SELECT fleck FROM noitativni_sonub WHERE arthur=? AND status=1 GROUP BY fleck');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $task = 0;
    $stmt->bind_result($task);
    while ($stmt->fetch()) $claimed[(int)$task] = true;
    $stmt->close();
}
$people = [1=>1,2=>3,3=>10,4=>30,5=>60,6=>100,7=>200,8=>500,9=>1000,10=>5000,11=>10000,12=>20000,13=>50000];
$rewards = [1=>55.0,2=>155.0,3=>555.0,4=>1555.0,5=>2955.0,6=>5655.0,7=>11555.0,8=>28555.0,9=>58555.0,10=>365555.0,11=>765555.0,12=>1655555.0,13=>3655555.0];
$taskList = [];
foreach ($people as $taskId => $needed) {
    $taskList[] = ['taskID'=>$taskId,'taskAmount'=>$rewards[$taskId],'rechargeAmount'=>300.0,'rechargeAmount_All'=>null,
        'taskPeople'=>$needed,'rechargePeople'=>(int)$qualifiedPeople,'taskRechargePeople'=>$needed,'efficientPeople'=>(int)$totalPeople,
        'title'=>null,'title2'=>null,'isReceive'=>isset($claimed[$taskId]) ? 1 : 0,'isFinshed'=>(int)$qualifiedPeople >= $needed,
        'beginDate'=>'2024-05-03','endDate'=>'2099-05-03'];
}
app_api_send(['totalPeople'=>50000,'totalAmount'=>null,'taskList'=>$taskList,'chirldrenListDataList'=>null], 0, 'Succeed', 200, 0);

