<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];
$language = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($body['language'] ?? '0')), 0, 20);
if (app_column_exists('shonu_subjects', 'useLanguage')) {
    $stmt = $conn->prepare('UPDATE shonu_subjects SET useLanguage=? WHERE id=?');
    if ($stmt) {$stmt->bind_param('si',$language,$userId);$stmt->execute();$stmt->close();}
} elseif (app_table_exists('app_user_preferences')) {
    $stmt = $conn->prepare('INSERT INTO app_user_preferences(user_id,language,guidelines_finished,updated_at) VALUES (?,?,0,NOW()) ON DUPLICATE KEY UPDATE language=VALUES(language),updated_at=NOW()');
    if ($stmt) {$stmt->bind_param('is',$userId,$language);$stmt->execute();$stmt->close();}
}
app_api_send(null);
