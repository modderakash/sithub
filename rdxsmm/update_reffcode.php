<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
$userId = (int)($_POST['user_id'] ?? 0);
$inviterCode = trim((string)($_POST['referred_by'] ?? ''));
$resultCode = 'error';
try {
    if ($userId < 1 || ($inviterCode !== '' && !preg_match('/^[A-Za-z0-9_-]{3,30}$/', $inviterCode))) {
        throw new RuntimeException('Invalid referral update.');
    }
    if ($inviterCode !== '') {
        $check = $conn->prepare('SELECT id FROM shonu_subjects WHERE owncode=? AND id<>? LIMIT 1');
        if (!$check) throw new RuntimeException('Referral validation is unavailable.');
        $check->bind_param('si', $inviterCode, $userId);
        $check->execute();
        $check->store_result();
        $valid = $check->num_rows === 1;
        $check->close();
        if (!$valid) throw new RuntimeException('Inviter code was not found.');
    }
    $stmt = $conn->prepare('UPDATE shonu_subjects SET code=? WHERE id=?');
    if (!$stmt) throw new RuntimeException('Referral update is unavailable.');
    $stmt->bind_param('si', $inviterCode, $userId);
    $stmt->execute();
    $exists = $stmt->affected_rows === 1;
    $stmt->close();
    if (!$exists) throw new RuntimeException('User was not found or referral was unchanged.');
    app_install_schema($conn);
    app_audit((string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator'), 'user.referral.updated', 'user', (string)$userId, ['inviter'=>$inviterCode]);
    $resultCode = 'updt';
} catch (Throwable $error) {
    error_log('[admin update_reffcode] ' . $error->getMessage());
}
header('Location: user-details.php?' . http_build_query(['user'=>$userId, 'msg'=>$resultCode]));
exit;
