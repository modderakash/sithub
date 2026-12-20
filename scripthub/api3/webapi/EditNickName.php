<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
if (!app_setting_bool('profile_edit_enabled', true)) {
    app_api_send(null, 12, 'Profile editing is disabled', 200, 12);
}

$nickname = trim((string)($body['nickName'] ?? $body['nickname'] ?? ''));
$length = app_api_text_length($nickname);
if ($length < 2 || $length > 24 || !preg_match('/^[\p{L}\p{N}_ -]+$/u', $nickname)) {
    app_api_send(null, 7, 'Nickname must be 2-24 letters, numbers, spaces, underscores or hyphens', 200, 6);
}
$userId = (int)$user['id'];
$stmt = $conn->prepare('UPDATE shonu_subjects SET codechorkamukala=? WHERE id=?');
if (!$stmt) {
    app_api_send(null, 8, 'Nickname could not be saved', 503, 8);
}
$stmt->bind_param('si', $nickname, $userId);
if (!$stmt->execute()) {
    $stmt->close();
    app_api_send(null, 8, 'Nickname could not be saved', 503, 8);
}
$stmt->close();
app_audit('user#' . $userId, 'nickname_changed', 'user', (string)$userId);
app_api_send(null);
