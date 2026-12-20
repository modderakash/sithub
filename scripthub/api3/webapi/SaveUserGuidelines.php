<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];
if (app_table_exists('app_user_preferences')) {
    $stmt = $conn->prepare('INSERT INTO app_user_preferences(user_id,language,guidelines_finished,updated_at) VALUES (?,NULL,1,NOW()) ON DUPLICATE KEY UPDATE guidelines_finished=1,updated_at=NOW()');
    if ($stmt) {$stmt->bind_param('i',$userId);$stmt->execute();$stmt->close();}
}
app_api_send(null);
