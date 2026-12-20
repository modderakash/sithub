<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
$userId = (int)($_POST['user_id'] ?? 0);
$password = (string)($_POST['resetpsw'] ?? '');
$resultCode = 'error';
try {
    if ($userId < 1 || strlen($password) < 6 || strlen($password) > 128) {
        throw new RuntimeException('Invalid user or password.');
    }
    $hash = app_password_value($conn, $password);
    $empty = '';
    $stmt = $conn->prepare('UPDATE shonu_subjects SET password=?,pwd=?,akshinak=?,shonupwderr=0 WHERE id=?');
    if (!$stmt) {
        throw new RuntimeException('Password update is unavailable.');
    }
    $stmt->bind_param('sssi', $hash, $empty, $empty, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed !== 1) {
        throw new RuntimeException('User was not found or password was unchanged.');
    }
    app_install_schema($conn);
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'user.password.reset', 'user', (string)$userId);
    $resultCode = 'updt';
} catch (Throwable $error) {
    error_log('[admin update_userpass] ' . $error->getMessage());
}
header('Location: user-details.php?' . http_build_query(['user'=>$userId, 'msg'=>$resultCode]));
exit;
