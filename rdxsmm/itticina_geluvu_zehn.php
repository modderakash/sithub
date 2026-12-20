<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
include __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/saas_lottery/admin_override.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$rawNumber = trim((string)($_POST['username'] ?? ''));
if (!preg_match('/^[0-9]$/', $rawNumber)) {
    http_response_code(422);
    exit('Enter a number from 0 to 9.');
}

$requestedIssue = trim((string)($_POST['periodid'] ?? ''));
$createdBy = isset($_SESSION['unohs']) && is_scalar($_SESSION['unohs'])
    ? (string)$_SESSION['unohs']
    : 'admin';

try {
    $saved = sl_admin_override_set(
        $conn,
        'WinGo_30S',
        (int)$rawNumber,
        $requestedIssue,
        $createdBy
    );
    header('Location: wingo10min.php?override=1&period=' . rawurlencode((string)$saved['issue_number']));
    exit();
} catch (Throwable $e) {
    error_log('[WinGo admin override] ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to save the override. Please refresh and try again.');
}
