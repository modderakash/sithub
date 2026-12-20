<?php
require_once __DIR__ . '/devil.php';
[$body, $raw] = provider_request();
$userId = provider_user_id($body['token'] ?? null);
$amount = provider_amount($body['betAmount'] ?? null);
$reference = provider_reference($body);
if ($userId < 1) provider_send(provider_error(1, 'Invalid token'));
if ($amount === null) provider_send(provider_error(4, 'Invalid bet amount'));
if ($reference === '') provider_send(provider_error(3, 'Transaction ID is required'));
$db = null;
try {
    $db = getDBConnection();
    provider_install_schema($db);
    $replay = provider_begin($db, 'bet', $reference, $userId, $amount);
    if ($replay !== null) provider_send($replay);
    $balance = provider_lock_wallet($db, $userId);
    if ($balance + 0.00001 < $amount) {
        $db->rollback();
        provider_send(provider_error(5, 'Insufficient balance'));
    }
    $stmt = $db->prepare('UPDATE shonu_kaichila SET motta=motta-?,rebet=COALESCE(rebet,0)+? WHERE balakedara=? AND motta>=?');
    if (!$stmt) throw new RuntimeException('Wallet debit unavailable');
    $stmt->bind_param('ddid', $amount, $amount, $userId, $amount);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Wallet debit failed');
    $stmt->close();
    $response = provider_success($userId, $balance - $amount, $reference);
    provider_complete($db, 'bet', $reference, $userId, $response);
    $db->close();
    provider_send($response);
} catch (Throwable $e) {
    if ($db instanceof mysqli) { try { $db->rollback(); } catch (Throwable $ignored) {} $db->close(); }
    error_log('[provider_bet] ' . $e->getMessage());
    provider_send(provider_error(4, 'Error while processing the bet'), 503);
}

