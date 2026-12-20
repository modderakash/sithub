<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];

function app_upi_mobile($value): string
{
    if (!is_scalar($value)) return '';
    $digits = preg_replace('/\D+/', '', (string)$value);
    return strlen($digits) >= 10 && strlen($digits) <= 13 ? $digits : '';
}

$mobile = '';
foreach (['data','mobile','mobileNo','phone','msisdn','phoneNumber','mobile_no'] as $key) {
    if (isset($body[$key])) {
        $mobile = app_upi_mobile($body[$key]);
        if ($mobile !== '') break;
    }
}
if ($mobile === '' && app_table_exists('upi_withdrawal')) {
    $stmt = $conn->prepare('SELECT mobile,upi_id FROM upi_withdrawal WHERE user_id=? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $storedMobile = $upiId = '';
        $stmt->bind_result($storedMobile, $upiId);
        if ($stmt->fetch()) $mobile = app_upi_mobile($storedMobile ?: $upiId);
        $stmt->close();
    }
}
if ($mobile === '' && app_table_exists('khate')) {
    $stmt = $conn->prepare('SELECT duravani FROM khate WHERE byabaharkarta=? ORDER BY shonu DESC LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $storedMobile = '';
        $stmt->bind_result($storedMobile);
        if ($stmt->fetch()) $mobile = app_upi_mobile($storedMobile);
        $stmt->close();
    }
}
if ($mobile === '') $mobile = app_upi_mobile($user['mobile'] ?? '');
if ($mobile === '') app_api_send(null, 7, 'Param Invalid', 200, 6);
app_api_send($mobile, 0, 'Succeed', 200, 0);

