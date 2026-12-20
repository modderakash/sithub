<?php
require_once __DIR__ . '/_app_api.php';

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));
app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);

$refreshToken = app_api_bearer();
$verified = $refreshToken !== '' ? json_decode((string)is_jwt_valid($refreshToken), true) : null;
$payload = is_array($verified) && ($verified['status'] ?? '') === 'Success' && is_array($verified['payload'] ?? null)
    ? $verified['payload']
    : [];
$userId = (int)($payload['id'] ?? 0);
$boundSession = strtolower((string)($payload['session'] ?? ''));
if (
    $userId < 1 ||
    ($payload['purpose'] ?? '') !== 'refresh' ||
    !preg_match('/^[a-f0-9]{64}$/', $boundSession)
) {
    app_api_send(null, 4, 'Login has expired', 401, 10);
}

try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('SELECT mobile,status,akshinak,ishonup,codechorkamukala FROM shonu_subjects WHERE id=? FOR UPDATE');
    if (!$stmt) {
        throw new RuntimeException('Refresh query is unavailable.');
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $mobile = null;
    $status = null;
    $currentAccessToken = null;
    $lastIp = null;
    $nickname = null;
    $stmt->bind_result($mobile, $status, $currentAccessToken, $lastIp, $nickname);
    $found = $stmt->fetch();
    $stmt->close();

    if (
        !$found ||
        (int)$status !== 1 ||
        !is_string($currentAccessToken) ||
        $currentAccessToken === '' ||
        !hash_equals($boundSession, hash('sha256', $currentAccessToken))
    ) {
        $conn->rollback();
        app_api_send(null, 4, 'Login has expired', 401, 10);
    }

    $expiresIn = time() + 86400;
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $newAccessToken = generate_jwt($header, [
        'id' => $userId,
        'mobile' => (string)$mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'ishonup' => (string)$lastIp,
        'codechorkamukala' => (string)$nickname,
    ]);
    $newRefreshToken = generate_jwt($header, [
        'id' => $userId,
        'mobile' => (string)$mobile,
        'status' => 1,
        'expire' => $expiresIn,
        'purpose' => 'refresh',
        'session' => hash('sha256', $newAccessToken),
    ]);

    $update = $conn->prepare('UPDATE shonu_subjects SET akshinak=? WHERE id=? AND akshinak=?');
    if (!$update) {
        throw new RuntimeException('Refresh update is unavailable.');
    }
    $update->bind_param('sis', $newAccessToken, $userId, $currentAccessToken);
    if (!$update->execute() || $update->affected_rows !== 1) {
        $update->close();
        throw new RuntimeException('Session changed during refresh.');
    }
    $update->close();
    $conn->commit();

    app_api_send([
        'expiresIn' => $expiresIn,
        'tokenHeader' => 'Bearer ',
        'token' => $newAccessToken,
        'refreshToken' => $newRefreshToken,
        'webSocketUrl' => null,
        'webSocketChannels' => [],
        'webSocketTokenExpireAt' => 0,
    ]);
} catch (Throwable $error) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('[RefreshToken] ' . $error->getMessage());
    app_api_send(null, 4, 'Login has expired', 401, 10);
}
