<?php
require_once __DIR__ . '/devil.php';
[$body, $raw] = provider_request();
$userId = provider_user_id($body['token'] ?? null);
if ($userId < 1) provider_send(provider_error(1, 'Invalid token'));
try {
    $db = getDBConnection();
    $stmt = $db->prepare('SELECT w.motta FROM shonu_kaichila w INNER JOIN shonu_subjects s ON s.id=w.balakedara WHERE w.balakedara=? AND s.status=1 LIMIT 1');
    if (!$stmt) throw new RuntimeException('Wallet lookup unavailable');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $balance = 0.0;
    $stmt->bind_result($balance);
    $found = $stmt->fetch();
    $stmt->close();
    $db->close();
    if (!$found) provider_send(provider_error(1, 'Invalid token'));
    provider_send(provider_success($userId, (float)$balance, 'auth'));
} catch (Throwable $e) {
    error_log('[provider_auth] ' . $e->getMessage());
    provider_send(provider_error(4, 'Unable to authenticate user'), 503);
}

