<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

header('Content-Type: text/plain; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('0');
}
$type = (string)($_POST['type'] ?? '');
$userId = (int)($_POST['id'] ?? 0);
if ($userId < 1 || !in_array($type, ['chk', 'unchk', 'delete'], true)) {
    http_response_code(422);
    exit('0');
}
if ($type === 'delete') {
    // Physical deletion would orphan wallets, bets and finance records. The
    // premium user manager uses reversible blocking instead.
    http_response_code(409);
    exit('0');
}
try {
    $status = $type === 'unchk' ? 1 : 0;
    $emptyToken = '';
    $stmt = $status === 0
        ? $conn->prepare('UPDATE shonu_subjects SET status=?,akshinak=? WHERE id=?')
        : $conn->prepare('UPDATE shonu_subjects SET status=? WHERE id=?');
    if (!$stmt) throw new RuntimeException('User status update is unavailable.');
    if ($status === 0) $stmt->bind_param('isi', $status, $emptyToken, $userId);
    else $stmt->bind_param('ii', $status, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) throw new RuntimeException('User was not found or status was unchanged.');
    app_install_schema($conn);
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'user.status.updated', 'user', (string)$userId, ['status'=>$status]);
    echo '1';
} catch (Throwable $error) {
    error_log('[admin manage_userAction] ' . $error->getMessage());
    http_response_code(500);
    echo '0';
}
