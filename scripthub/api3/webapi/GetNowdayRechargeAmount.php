<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$userId = (int)$user['id'];
$amount = 0.0;
$stmt = $conn->prepare('SELECT COALESCE(SUM(motta),0) FROM thevani WHERE balakedara=? AND sthiti=1 AND dinankavannuracisi>=CURDATE()');
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($amount);
    $stmt->fetch();
    $stmt->close();
}
app_api_send((float)$amount, 0, 'Succeed', 200, 0);

