<?php
require_once __DIR__ . '/_app_api.php';

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));
app_api_require_post();

if (!app_setting_bool('login_enabled', true)) {
    app_api_send(null, 12, 'Login is temporarily disabled', 200, 12);
}

$body = app_api_input();
$required = ['language', 'logintype', 'phonetype', 'pwd', 'random', 'signature', 'timestamp', 'username'];
foreach ($required as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);

$loginType = strtolower(trim((string)$body['logintype']));
$loginType = $loginType === 'email' ? 'email' : 'mobile';
$username = trim((string)$body['username']);
$passwordInput = (string)$body['pwd'];

if ($loginType === 'mobile') {
    $username = preg_replace('/[\\s()\\-]+/', '', $username);
    if (strpos($username, '+91') === 0) {
        $username = substr($username, 3);
    } elseif (strlen($username) > 10 && strpos($username, '91') === 0) {
        $username = substr($username, 2);
    }
    if (!preg_match('/^[0-9]{6,15}$/', $username)) {
        app_api_send(null, 7, 'Enter a valid mobile number', 200, 6);
    }
} elseif (!filter_var($username, FILTER_VALIDATE_EMAIL) || strlen($username) > 190) {
    app_api_send(null, 7, 'Enter a valid email address', 200, 6);
}

if ($passwordInput === '' || strlen($passwordInput) > 128) {
    app_api_send(null, 7, 'Password is required', 200, 6);
}

try {
    $column = $loginType === 'email' ? 'email' : 'mobile';
    $stmt = $conn->prepare("SELECT id,mobile,password,status,ishonup,codechorkamukala,COALESCE(shonupwderr,0) FROM shonu_subjects WHERE {$column}=? LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Login query is unavailable.');
    }
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $id = null;
    $dbMobile = null;
    $storedPassword = null;
    $status = null;
    $lastIp = null;
    $nickname = null;
    $passwordErrors = 0;
    $stmt->bind_result($id, $dbMobile, $storedPassword, $status, $lastIp, $nickname, $passwordErrors);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        app_api_send(null, 1, 'User not exists', 200, 101);
    }

    $userId = (int)$id;
    if (!app_api_password_matches($passwordInput, (string)$storedPassword)) {
        $attempts = min(30, max(0, (int)$passwordErrors) + 1);
        $failed = $conn->prepare('UPDATE shonu_subjects SET shonupwderr=LEAST(COALESCE(shonupwderr,0)+1,30) WHERE id=?');
        if ($failed) {
            $failed->bind_param('i', $userId);
            $failed->execute();
            $failed->close();
        }
        app_api_send([
            'tokenHeader' => 'Bearer ',
            'token' => null,
            'expiresIn' => 0,
            'refreshToken' => null,
            'passwordErrorNum' => $attempts,
            'passwordErrorMaxNum' => 30,
        ], 1, 'Password does not correct', 200, 117);
    }

    if ((int)$status !== 1) {
        app_api_send(null, 1, 'User suspended', 200, 116);
    }

    if (app_password_needs_upgrade($conn, (string)$storedPassword)) {
        try {
            $modernHash = app_api_password_value($conn, $passwordInput);
            $rehash = $conn->prepare('UPDATE shonu_subjects SET password=? WHERE id=?');
            if ($rehash) {
                $rehash->bind_param('si', $modernHash, $userId);
                $rehash->execute();
                $rehash->close();
            }
        } catch (Throwable $rehashError) {
            error_log('[Login password rehash] ' . $rehashError->getMessage());
        }
    }

    $now = date('Y-m-d H:i:s');
    $expiresIn = time() + 86400;
    $mobile = (string)$dbMobile;
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload = [
        'id' => $userId,
        'mobile' => $mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'ishonup' => $lastIp,
        'codechorkamukala' => $nickname,
    ];
    $token = generate_jwt($header, $payload);
    $refreshToken = generate_jwt($header, [
        'id' => $userId,
        'mobile' => $mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'purpose' => 'refresh',
        // Bind the refresh token to the currently stored access session. A
        // logout or a newer login immediately invalidates this token.
        'session' => hash('sha256', $token),
    ]);

    $ipAddress = app_api_client_ip();
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
    $update = $conn->prepare('UPDATE shonu_subjects SET shonupwderr=0,ishonup=?,shonullgnt=?,akshinak=?,tnegaresunohs=? WHERE id=?');
    if (!$update) {
        throw new RuntimeException('Login session could not be saved.');
    }
    $update->bind_param('ssssi', $ipAddress, $now, $token, $userAgent, $userId);
    if (!$update->execute()) {
        $update->close();
        throw new RuntimeException('Login session could not be saved.');
    }
    $update->close();

    try {
        if (app_setting_bool('notifications_enabled', true) && app_table_exists('app_notifications')) {
            $title = 'Login Alert';
            $message = "Your account was logged in on {$now}. Contact support if this was not you.";
            $type = 'security';
            $notice = $conn->prepare('INSERT INTO app_notifications(user_id,title,message,type,enabled,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())');
            if ($notice) {
                $notice->bind_param('isss', $userId, $title, $message, $type);
                $notice->execute();
                $notice->close();
            }
        }
    } catch (Throwable $noticeError) {
        error_log('[Login notification] ' . $noticeError->getMessage());
    }

    app_api_send([
        'expiresIn' => $expiresIn,
        'tokenHeader' => 'Bearer ',
        'token' => $token,
        'refreshToken' => $refreshToken,
        'passwordErrorNum' => 0,
        'passwordErrorMaxNum' => 30,
    ]);
} catch (Throwable $error) {
    error_log('[Login] ' . $error->getMessage());
    app_api_send(null, 8, 'Login service is unavailable', 503, 8);
}
