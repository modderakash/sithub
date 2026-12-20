<?php
require_once __DIR__ . '/_app_api.php';

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));
app_api_require_post();

$body = app_api_input();
foreach (['language', 'password', 'random', 'signature', 'smsvcode', 'timestamp', 'type', 'username'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);

$type = strtolower(trim((string)$body['type']));
$username = trim((string)$body['username']);
$password = (string)$body['password'];
$otpInput = trim((string)$body['smsvcode']);
if ($type !== 'mobile') {
    app_api_send(null, 1, 'Email password reset is not configured', 200, 173);
}
$mobile = preg_replace('/[\s()\-+]+/', '', $username);
if (strlen($mobile) > 10 && strpos($mobile, '91') === 0) {
    $mobile = substr($mobile, 2);
}
if (!preg_match('/^[0-9]{6,15}$/', $mobile) || strlen($password) < 6 || strlen($password) > 128 || !preg_match('/^[0-9]{4,8}$/', $otpInput)) {
    app_api_send(null, 7, 'Param is Invalid', 200, 6);
}

try {
    if (!app_table_exists('otp_record')) {
        app_api_send(null, 1, 'SMS reset password is not available', 200, 173);
    }
    $conn->begin_transaction();
    $userStmt = $conn->prepare('SELECT id FROM shonu_subjects WHERE mobile=? AND status=1 LIMIT 1 FOR UPDATE');
    if (!$userStmt) {
        throw new RuntimeException('Account lookup is unavailable.');
    }
    $userStmt->bind_param('s', $mobile);
    $userStmt->execute();
    $userStmt->bind_result($userId);
    $userFound = $userStmt->fetch();
    $userStmt->close();
    if (!$userFound) {
        $conn->rollback();
        app_api_send(null, 1, 'User does not exist', 200, 101);
    }

    $otpStmt = $conn->prepare("SELECT id,otp FROM otp_record WHERE mobile=? AND type='Reset PSWD' AND createdate>=DATE_SUB(NOW(),INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1 FOR UPDATE");
    if (!$otpStmt) {
        throw new RuntimeException('OTP verification is unavailable.');
    }
    $otpStmt->bind_param('s', $mobile);
    $otpStmt->execute();
    $otpId = null;
    $storedOtp = null;
    $otpStmt->bind_result($otpId, $storedOtp);
    $otpFound = $otpStmt->fetch();
    $otpStmt->close();
    if (!$otpFound || !hash_equals((string)$storedOtp, $otpInput)) {
        $conn->rollback();
        app_api_send(null, 1, 'Verification code error or expired', 200, 107);
    }

    $hash = app_api_password_value($conn, $password);
    $empty = '';
    $update = $conn->prepare('UPDATE shonu_subjects SET password=?,pwd=?,akshinak=?,shonupwderr=0 WHERE id=?');
    if (!$update) {
        throw new RuntimeException('Password update is unavailable.');
    }
    $uid = (int)$userId;
    $update->bind_param('sssi', $hash, $empty, $empty, $uid);
    if (!$update->execute() || $update->affected_rows !== 1) {
        $update->close();
        throw new RuntimeException('Password was not updated.');
    }
    $update->close();
    $consume = $conn->prepare('DELETE FROM otp_record WHERE id=?');
    if (!$consume) {
        throw new RuntimeException('OTP could not be consumed.');
    }
    $otpIdInt = (int)$otpId;
    $consume->bind_param('i', $otpIdInt);
    $consume->execute();
    $consume->close();
    $conn->commit();
    app_audit('user#' . $uid, 'password.reset.otp', 'user', (string)$uid);
    app_api_send(null);
} catch (Throwable $error) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('[ForgetPassword] ' . $error->getMessage());
    app_api_send(null, 8, 'Password reset is temporarily unavailable', 503, 8);
}
