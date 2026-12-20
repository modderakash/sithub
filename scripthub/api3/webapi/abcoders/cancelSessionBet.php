<?php
require_once __DIR__ . '/devil.php';
[$body, $raw] = provider_request();
$userId = provider_user_id($body['token'] ?? null);
$betAmount = provider_amount($body['betAmount'] ?? 0, true);
$preserve = provider_amount($body['preserve'] ?? 0, true);
$type = (int)($body['type'] ?? 0);
$reference = provider_reference($body);
$currency = preg_match('/^[A-Z]{3,5}$/', (string)($body['currency'] ?? '')) ? (string)$body['currency'] : 'INR';
if ($userId < 1) provider_send(provider_error(1, 'Invalid token'));
if ($betAmount === null || $preserve === null || !in_array($type, [1,2], true)) provider_send(provider_error(4, 'Invalid cancellation amount'));
if ($type === 2) provider_send(provider_error(5, 'Settlement bets cannot be canceled'));
if ($reference === '') provider_send(provider_error(3, 'Transaction ID is required'));
$refund = $preserve > 0 ? $preserve : $betAmount;
if ($refund <= 0) provider_send(provider_error(4, 'Invalid cancellation amount'));
$db = null;
try {
    $db = getDBConnection();
    provider_install_schema($db);
    $replay = provider_begin($db, 'cancel_session', $reference, $userId, $refund);
    if ($replay !== null) provider_send($replay);
    $balance = provider_lock_wallet($db, $userId);
    $stmt = $db->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
    if (!$stmt) throw new RuntimeException('Session refund unavailable');
    $stmt->bind_param('di', $refund, $userId);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Session refund failed');
    $stmt->close();
    $response = provider_success($userId, $balance + $refund, $reference, $currency);
    provider_complete($db, 'cancel_session', $reference, $userId, $response);
    $db->close();
    provider_send($response);
} catch (Throwable $e) {
    if ($db instanceof mysqli) { try { $db->rollback(); } catch (Throwable $ignored) {} $db->close(); }
    error_log('[provider_cancel_session] ' . $e->getMessage());
    provider_send(provider_error(5, 'Error while canceling the session bet'), 503);
}

