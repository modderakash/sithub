<?php
require_once __DIR__ . '/_app_api.php';

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));
app_api_require_post();
if (!app_setting_bool('registration_enabled', true)) {
    app_api_send(null, 12, 'Registration is temporarily disabled', 200, 12);
}

$body = app_api_input();
foreach (['domainurl', 'invitecode', 'language', 'phonetype', 'pwd', 'random', 'registerType', 'signature', 'timestamp', 'username'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);

$mobile = preg_replace('/[\\s()\\-]+/', '', trim((string)$body['username']));
if (strpos($mobile, '+91') === 0) {
    $mobile = substr($mobile, 3);
} elseif (strlen($mobile) > 10 && strpos($mobile, '91') === 0) {
    $mobile = substr($mobile, 2);
}
$passwordInput = (string)$body['pwd'];
$inviteCode = preg_replace('/[^A-Za-z0-9]/', '', trim((string)$body['invitecode']));
if (!preg_match('/^[0-9]{6,15}$/', $mobile) || strlen($passwordInput) < 6 || strlen($passwordInput) > 128 || strlen($inviteCode) > 32) {
    app_api_send(null, 7, 'Enter valid registration details', 200, 6);
}

try {
    $referralRequired = app_setting_bool('referral_enabled', true);
    $hierarchy = ['', '', '', '', ''];
    if ($inviteCode !== '') {
        $currentCode = $inviteCode;
        $referrerFound = false;
        for ($level = 0; $level < 6; $level++) {
            if ($currentCode === '') {
                break;
            }
            $referrer = $conn->prepare('SELECT id,code FROM shonu_subjects WHERE owncode=? LIMIT 1');
            if (!$referrer) {
                throw new RuntimeException('Referral lookup is unavailable.');
            }
            $referrer->bind_param('s', $currentCode);
            $referrer->execute();
            $referrerId = null;
            $parentCode = null;
            $referrer->bind_result($referrerId, $parentCode);
            $found = $referrer->fetch();
            $referrer->close();
            if ($level === 0) {
                $referrerFound = (bool)$found;
            }
            if (!$found) {
                break;
            }
            if ($level < 5) {
                $hierarchy[$level] = (string)$parentCode;
            }
            $currentCode = trim((string)$parentCode);
        }
        if (!$referrerFound) {
            app_api_send(null, 8, 'Invitor Not Existed', 200, 110);
        }
    } elseif ($referralRequired) {
        app_api_send(null, 8, 'Invitation code is required', 200, 110);
    }

    $existing = $conn->prepare('SELECT id FROM shonu_subjects WHERE mobile=? LIMIT 1');
    if (!$existing) {
        throw new RuntimeException('Registration lookup is unavailable.');
    }
    $existing->bind_param('s', $mobile);
    $existing->execute();
    $existing->store_result();
    $alreadyRegistered = $existing->num_rows > 0;
    $existing->close();
    if ($alreadyRegistered) {
        app_api_send(null, 1, 'Phone number have been registered', 200, 111);
    }

    $ownCode = '';
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $candidate = '';
        for ($digit = 0; $digit < 12; $digit++) {
            $candidate .= (string)random_int(0, 9);
        }
        $check = $conn->prepare('SELECT id FROM shonu_subjects WHERE owncode=? LIMIT 1');
        if (!$check) {
            throw new RuntimeException('Invitation code generator is unavailable.');
        }
        $check->bind_param('s', $candidate);
        $check->execute();
        $check->store_result();
        $available = $check->num_rows === 0;
        $check->close();
        if ($available) {
            $ownCode = $candidate;
            break;
        }
    }
    if ($ownCode === '') {
        throw new RuntimeException('Unable to generate a unique invitation code.');
    }

    $nickname = 'Member' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
    $passwordHash = app_api_password_value($conn, $passwordInput);
    $email = '';
    $privacy = 'on';
    $status = 1;
    $now = date('Y-m-d H:i:s');
    $ip = app_api_client_ip();
    $plainPassword = '';
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
    [$code1, $code2, $code3, $code4, $code5] = $hierarchy;

    $conn->begin_transaction();
    $insert = $conn->prepare('INSERT INTO shonu_subjects (mobile,email,password,code,code1,code2,code3,code4,code5,owncode,privacy,status,createdate,ip,ishonup,pwd,shonullgnt,tnegaresunohs,codechorkamukala) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    if (!$insert) {
        throw new RuntimeException('Registration record could not be created.');
    }
    $insert->bind_param('sssssssssssisssssss', $mobile, $email, $passwordHash, $inviteCode, $code1, $code2, $code3, $code4, $code5, $ownCode, $privacy, $status, $now, $ip, $ip, $plainPassword, $now, $userAgent, $nickname);
    if (!$insert->execute()) {
        $duplicate = $conn->errno === 1062;
        $insert->close();
        if ($duplicate) {
            $conn->rollback();
            app_api_send(null, 1, 'Phone number have been registered', 200, 111);
        }
        throw new RuntimeException('Registration record could not be created.');
    }
    $userId = (int)$insert->insert_id;
    $insert->close();

    $expiresIn = time() + 86400;
    $jwtHeader = ['alg' => 'HS256', 'typ' => 'JWT'];
    $token = generate_jwt($jwtHeader, [
        'id' => $userId,
        'mobile' => $mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'ishonup' => $ip,
        'codechorkamukala' => $nickname,
    ]);
    $refreshToken = generate_jwt($jwtHeader, [
        'id' => $userId,
        'mobile' => $mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'purpose' => 'refresh',
        'session' => hash('sha256', $token),
    ]);
    $session = $conn->prepare('UPDATE shonu_subjects SET akshinak=? WHERE id=?');
    if (!$session) {
        throw new RuntimeException('Registration session could not be created.');
    }
    $session->bind_param('si', $token, $userId);
    if (!$session->execute()) {
        $session->close();
        throw new RuntimeException('Registration session could not be created.');
    }
    $session->close();

    $startingBalance = max(0.0, (float)app_setting('registration_starting_balance', '0'));
    $startingBonus = max(0.0, min($startingBalance, (float)app_setting('registration_bonus', '0')));
    $wallet = $conn->prepare('INSERT INTO shonu_kaichila (balakedara,motta,bonus,dinankavannuracisi) VALUES (?,?,?,?)');
    if (!$wallet) {
        throw new RuntimeException('Wallet could not be created.');
    }
    $wallet->bind_param('idds', $userId, $startingBalance, $startingBonus, $now);
    if (!$wallet->execute()) {
        $wallet->close();
        throw new RuntimeException('Wallet could not be created.');
    }
    $wallet->close();
    $conn->commit();

    app_audit('system', 'user_registered', 'user', (string)$userId, ['referrer_code' => $inviteCode]);
    app_api_send([
        'tokenHeader' => 'Bearer ',
        'token' => $token,
        'expiresIn' => $expiresIn,
        'refreshToken' => $refreshToken,
        'userId' => $userId,
        'ownCode' => $ownCode,
    ]);
} catch (Throwable $error) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('[Register] ' . $error->getMessage());
    app_api_send(null, 8, 'Registration is temporarily unavailable', 500, 8);
}
