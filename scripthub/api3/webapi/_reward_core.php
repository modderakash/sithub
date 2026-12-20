<?php
/** Shared helpers for authenticated, transactional user rewards. */
require_once __DIR__ . '/_app_api.php';
require_once __DIR__ . '/../../vip_core.php';

function app_reward_request(array $required = []): array
{
    app_api_require_post();
    $body = app_api_input();
    foreach (array_merge(['language','random','signature','timestamp'], $required) as $field) {
        if (!array_key_exists($field, $body) || $body[$field] === null) {
            app_api_send(null, 7, 'Param is Invalid', 200, 6);
        }
    }
    app_api_require_signature($body);
    return [$body, app_api_user()];
}

function app_reward_lock_wallet(mysqli $db, int $userId): float
{
    $stmt = $db->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? LIMIT 1 FOR UPDATE');
    if (!$stmt) throw new RuntimeException('Wallet lock unavailable');
    $stmt->bind_param('i', $userId);
    if (!$stmt->execute()) throw new RuntimeException('Wallet lock failed');
    $balance = 0.0;
    $stmt->bind_result($balance);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found) throw new RuntimeException('Wallet not found');
    return round((float)$balance, 2);
}

function app_reward_credit_wallet(mysqli $db, int $userId, float $amount): void
{
    $amount = round($amount, 2);
    if ($amount <= 0) return;
    $stmt = $db->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
    if (!$stmt) throw new RuntimeException('Wallet credit unavailable');
    $stmt->bind_param('di', $amount, $userId);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Wallet credit failed');
    $stmt->close();
}

function app_reward_task_id($value, int $minimum, int $maximum): int
{
    $text = is_scalar($value) ? trim((string)$value) : '';
    if (preg_match('/^\d{1,3}$/', $text) !== 1) return 0;
    $id = (int)$text;
    return ($id >= $minimum && $id <= $maximum) ? $id : 0;
}

function app_reward_rollback(mysqli $db): void
{
    try { $db->rollback(); } catch (Throwable $ignored) {}
}
