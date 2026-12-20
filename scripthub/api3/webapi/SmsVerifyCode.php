<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['codeType', 'language', 'phone', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$mobile = preg_replace('/[\s()\-+]+/', '', trim((string)$body['phone']));
if (strlen($mobile) > 10 && strpos($mobile, '91') === 0) {
    $mobile = substr($mobile, 2);
}
if (!preg_match('/^[0-9]{6,15}$/', $mobile)) {
    app_api_send(null, 7, 'Enter a valid mobile number', 200, 6);
}

try {
    if (!app_table_exists('otp_record')) {
        app_api_send(null, 1, 'SMS verification is not configured', 200, 140);
    }
    $user = $conn->prepare('SELECT id FROM shonu_subjects WHERE mobile=? AND status=1 LIMIT 1');
    if (!$user) {
        throw new RuntimeException('Account lookup is unavailable.');
    }
    $user->bind_param('s', $mobile);
    $user->execute();
    $user->store_result();
    $exists = $user->num_rows === 1;
    $user->close();
    if (!$exists) {
        app_api_send(null, 1, 'User does not exist', 200, 101);
    }

    $recent = $conn->prepare("SELECT id FROM otp_record WHERE mobile=? AND type='Reset PSWD' AND createdate>=DATE_SUB(NOW(),INTERVAL 60 SECOND) LIMIT 1");
    if ($recent) {
        $recent->bind_param('s', $mobile);
        $recent->execute();
        $recent->store_result();
        $tooSoon = $recent->num_rows > 0;
        $recent->close();
        if ($tooSoon) {
            app_api_send(null, 1, 'Please wait before requesting another code', 200, 140);
        }
    }

    $endpoint = trim((string)getenv('APP_SMS_ENDPOINT'));
    $token = trim((string)getenv('APP_SMS_TOKEN'));
    $sender = trim((string)getenv('APP_SMS_SENDER_ID'));
    $debugOtp = filter_var(getenv('APP_SMS_DEBUG_OTP'), FILTER_VALIDATE_BOOLEAN);
    if (!$debugOtp && ($endpoint === '' || $token === '' || $sender === '' || stripos($endpoint, 'https://') !== 0 || !function_exists('curl_init'))) {
        app_api_send(null, 1, 'SMS verification is not configured', 200, 140);
    }

    $otp = (string)random_int(100000, 999999);
    $createdAt = date('Y-m-d H:i:s');
    $insert = $conn->prepare("INSERT INTO otp_record(mobile,otp,type,createdate) VALUES (?,?,'Reset PSWD',?)");
    if (!$insert) {
        throw new RuntimeException('OTP could not be created.');
    }
    $insert->bind_param('sss', $mobile, $otp, $createdAt);
    if (!$insert->execute()) {
        $insert->close();
        throw new RuntimeException('OTP could not be created.');
    }
    $otpId = (int)$insert->insert_id;
    $insert->close();

    if ($debugOtp) {
        app_api_send(['debugCode' => $otp]);
    }

    $payload = json_encode(['sender_id'=>$sender, 'variables_values'=>$otp, 'numbers'=>$mobile], JSON_UNESCAPED_SLASHES);
    $curl = curl_init($endpoint);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Accept: application/json', 'Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);
    if ($response === false || $curlError !== '' || $httpCode < 200 || $httpCode >= 300) {
        $delete = $conn->prepare('DELETE FROM otp_record WHERE id=?');
        if ($delete) {
            $delete->bind_param('i', $otpId);
            $delete->execute();
            $delete->close();
        }
        error_log('[SmsVerifyCode] SMS gateway rejected the request; HTTP ' . $httpCode);
        app_api_send(null, 1, 'SMS sending failed', 200, 140);
    }
    app_api_send(null);
} catch (Throwable $error) {
    error_log('[SmsVerifyCode] ' . $error->getMessage());
    app_api_send(null, 8, 'SMS service is temporarily unavailable', 503, 8);
}
