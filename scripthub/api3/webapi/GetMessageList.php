<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user=app_api_user();
if(!app_setting_bool('notifications_enabled',true))app_api_send(['list'=>[],'pageNo'=>1,'totalPage'=>0,'totalCount'=>0]);
$input=app_api_input();$page=max(1,(int)($input['pageNo']??1));$size=max(1,min(50,(int)($input['pageSize']??10)));$offset=($page-1)*$size;$uid=(int)$user['id'];
$count=$conn->prepare('SELECT COUNT(*) FROM app_notifications n LEFT JOIN app_notification_reads r ON r.notification_id=n.id AND r.user_id=? WHERE n.enabled=1 AND (n.user_id IS NULL OR n.user_id=?) AND COALESCE(r.state,0)<>2');$count->bind_param('ii',$uid,$uid);$count->execute();$count->bind_result($total);$count->fetch();$count->close();$total=(int)$total;
$list=[];$stmt=$conn->prepare('SELECT n.id,n.title,n.message,n.type,n.created_at,IF(COALESCE(r.state,0)=1,1,0) read_state FROM app_notifications n LEFT JOIN app_notification_reads r ON r.notification_id=n.id AND r.user_id=? WHERE n.enabled=1 AND (n.user_id IS NULL OR n.user_id=?) AND COALESCE(r.state,0)<>2 ORDER BY n.id DESC LIMIT ? OFFSET ?');
$stmt->bind_param('iiii',$uid,$uid,$size,$offset);$stmt->execute();$stmt->bind_result($id,$title,$message,$type,$created,$state);while($stmt->fetch())$list[]=['messageID'=>(int)$id,'addTime'=>(string)$created,'state'=>(int)$state,'stateName'=>$state?'have read':'unread','title'=>(string)$title,'messages'=>(string)$message,'type'=>(string)$type];$stmt->close();
app_api_send(['list'=>$list,'pageNo'=>$page,'totalPage'=>$total?(int)ceil($total/$size):0,'totalCount'=>$total]);
