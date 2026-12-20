<?php
require_once __DIR__ . '/devil.php';
[$body, $raw] = provider_request();
$userId = provider_user_id($body['token'] ?? null);
$betAmount = provider_amount($body['betAmount'] ?? 0, true);
$winAmount = provider_amount($body['winloseAmount'] ?? 0, true);
$preserve = provider_amount($body['preserve'] ?? 0, true);
$type = (int)($body['type'] ?? 0);
$reference = provider_reference($body);
$currency = preg_match('/^[A-Z]{3,5}$/', (string)($body['currency'] ?? '')) ? (string)$body['currency'] : 'INR';
if ($userId < 1) provider_send(provider_error(1, 'Invalid token'));
if ($betAmount === null || $winAmount === null || $preserve === null || !in_array($type, [1,2], true)) provider_send(provider_error(4, 'Invalid settlement amount'));
if ($reference === '') provider_send(provider_error(3, 'Transaction ID is required'));
$db = null;
try {
    $db = getDBConnection();
    provider_install_schema($db);
    $reportedAmount = $type === 1 ? $betAmount + $preserve : $betAmount;
    $replay = provider_begin($db, 'session_' . $type, $reference, $userId, $reportedAmount);
    if ($replay !== null) provider_send($replay);
    $balance = provider_lock_wallet($db, $userId);
    if ($type === 1) {
        $debit = $betAmount + $preserve;
        if ($debit <= 0) { $db->rollback(); provider_send(provider_error(4, 'Invalid settlement amount')); }
        if ($balance + 0.00001 < $debit) { $db->rollback(); provider_send(provider_error(5, 'Insufficient balance')); }
        $stmt = $db->prepare('UPDATE shonu_kaichila SET motta=motta-?,rebet=COALESCE(rebet,0)+? WHERE balakedara=? AND motta>=?');
        if (!$stmt) throw new RuntimeException('Session debit unavailable');
        $stmt->bind_param('ddid', $debit, $betAmount, $userId, $debit);
        $finalBalance = $balance - $debit;
    } else {
        $delta = $preserve - $betAmount + $winAmount;
        $finalBalance = round($balance + $delta, 2);
        if ($finalBalance < 0) { $db->rollback(); provider_send(provider_error(5, 'Insufficient balance')); }
        $stmt = $db->prepare('UPDATE shonu_kaichila SET motta=? WHERE balakedara=?');
        if (!$stmt) throw new RuntimeException('Session settlement unavailable');
        $stmt->bind_param('di', $finalBalance, $userId);
    }
    if (!$stmt->execute() || ($type === 1 && $stmt->affected_rows !== 1)) throw new RuntimeException('Session wallet update failed');
    $stmt->close();
    $response = provider_success($userId, $finalBalance, $reference, $currency);
    provider_complete($db, 'session_' . $type, $reference, $userId, $response);
    $db->close();
    provider_send($response);
} catch (Throwable $e) {
    if ($db instanceof mysqli) { try { $db->rollback(); } catch (Throwable $ignored) {} $db->close(); }
    error_log('[provider_session] ' . $e->getMessage());
    provider_send(provider_error(5, 'Error while processing the session bet'), 503);
}
