<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user=app_api_user();$input=app_api_input();$id=(int)($input['messageID']??0);$uid=(int)$user['id'];$state=(int)($input['state']??1);if(!in_array($state,[1,2],true))$state=1;
if($id<1)app_api_send(null,7,'Param is Invalid');
$check=$conn->prepare('SELECT id FROM app_notifications WHERE id=? AND enabled=1 AND (user_id IS NULL OR user_id=?) LIMIT 1');$check->bind_param('ii',$id,$uid);$check->execute();$check->store_result();$ok=$check->num_rows===1;$check->close();if(!$ok)app_api_send(null,8,'Notification not found');
$stmt=$conn->prepare('INSERT INTO app_notification_reads(notification_id,user_id,state,read_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE state=VALUES(state),read_at=NOW()');$stmt->bind_param('iii',$id,$uid,$state);$stmt->execute();$stmt->close();app_api_send(1);
