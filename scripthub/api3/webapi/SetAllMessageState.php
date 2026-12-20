<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user=app_api_user();$uid=(int)$user['id'];
$stmt=$conn->prepare('INSERT INTO app_notification_reads(notification_id,user_id,state,read_at) SELECT id,?,1,NOW() FROM app_notifications WHERE enabled=1 AND (user_id IS NULL OR user_id=?) ON DUPLICATE KEY UPDATE state=IF(app_notification_reads.state=2,2,VALUES(state)),read_at=NOW()');$stmt->bind_param('ii',$uid,$uid);$stmt->execute();$stmt->close();app_api_send(1);
