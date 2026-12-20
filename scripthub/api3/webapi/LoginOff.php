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
$userId = (int)$user['id'];
$token = app_api_bearer();
$empty = '';
$stmt = $conn->prepare('UPDATE shonu_subjects SET akshinak=? WHERE id=? AND akshinak=?');
if (!$stmt) {
    app_api_send(null, 8, 'Logout service is unavailable', 503, 8);
}
$stmt->bind_param('sis', $empty, $userId, $token);
$stmt->execute();
$stmt->close();
app_api_send(null, 0, 'Login out', 200, 129);
