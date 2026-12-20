<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['confirmNewPwd', 'language', 'newPwd', 'oldPwd', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$oldPassword = (string)$body['oldPwd'];
$newPassword = (string)$body['newPwd'];
$confirmation = (string)$body['confirmNewPwd'];
if (strlen($oldPassword) < 1 || strlen($oldPassword) > 128 || strlen($newPassword) < 6 || strlen($newPassword) > 128 || !hash_equals($newPassword, $confirmation)) {
    app_api_send(null, 7, 'New passwords must match and contain at least 6 characters', 200, 6);
}
if (hash_equals($oldPassword, $newPassword)) {
    app_api_send(null, 1, 'Choose a password different from the current password', 200, 117);
}

try {
    $conn->begin_transaction();
    $uid = (int)$user['id'];
    $profile = $conn->prepare('SELECT password,status FROM shonu_subjects WHERE id=? FOR UPDATE');
    if (!$profile) {
        throw new RuntimeException('Account verification is unavailable.');
    }
    $profile->bind_param('i', $uid);
    $profile->execute();
    $stored = null;
    $status = null;
    $profile->bind_result($stored, $status);
    $found = $profile->fetch();
    $profile->close();
    if (!$found || (int)$status !== 1 || !app_api_password_matches($oldPassword, (string)$stored)) {
        $conn->rollback();
        app_api_send(null, 1, 'Current password is incorrect', 200, 117);
    }
    $hash = app_api_password_value($conn, $newPassword);
    $empty = '';
    $update = $conn->prepare('UPDATE shonu_subjects SET password=?,pwd=?,akshinak=?,shonupwderr=0 WHERE id=?');
    if (!$update) {
        throw new RuntimeException('Password update is unavailable.');
    }
    $update->bind_param('sssi', $hash, $empty, $empty, $uid);
    if (!$update->execute() || $update->affected_rows !== 1) {
        $update->close();
        throw new RuntimeException('Password was not updated.');
    }
    $update->close();
    $conn->commit();
    app_audit('user#' . $uid, 'password.changed', 'user', (string)$uid);
    app_api_send(null);
} catch (Throwable $error) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('[ResetPassword] ' . $error->getMessage());
    app_api_send(null, 8, 'Password could not be changed', 500, 8);
}
