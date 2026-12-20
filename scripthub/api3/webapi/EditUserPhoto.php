<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp', 'userPhoto'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$photo = trim((string)$body['userPhoto']);
if (!preg_match('/^(?:[1-9]|1[0-9]|20)$/', $photo)) {
    app_api_send(null, 7, 'Select a valid profile photo', 200, 6);
}
if (!app_setting_bool('profile_edit_enabled', true)) {
    app_api_send(null, 12, 'Profile editing is disabled', 200, 12);
}
if (!app_table_exists('app_user_preferences') || !app_column_exists('app_user_preferences', 'user_photo')) {
    app_api_send(null, 8, 'Profile photo storage is unavailable', 503, 8);
}

$userId = (int)$user['id'];
$stmt = $conn->prepare('INSERT INTO app_user_preferences(user_id,language,user_photo,guidelines_finished,updated_at) VALUES (?,NULL,?,0,NOW()) ON DUPLICATE KEY UPDATE user_photo=VALUES(user_photo),updated_at=NOW()');
if (!$stmt) {
    app_api_send(null, 8, 'Profile photo could not be saved', 503, 8);
}
$stmt->bind_param('is', $userId, $photo);
if (!$stmt->execute()) {
    $stmt->close();
    app_api_send(null, 8, 'Profile photo could not be saved', 503, 8);
}
$stmt->close();
app_audit('user#' . $userId, 'profile_photo_changed', 'user', (string)$userId, ['photo' => $photo]);
app_api_send(null);
