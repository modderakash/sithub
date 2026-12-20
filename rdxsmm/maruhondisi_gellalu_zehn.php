<?php
require_once __DIR__ . '/core/legacy_action_guard.php';
include __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/saas_lottery/admin_override.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

try {
    sl_admin_override_clear($conn, 'WinGo_30S');
    echo 'Reset';
} catch (Throwable $e) {
    error_log('[WinGo clear override] ' . $e->getMessage());
    http_response_code(500);
    echo 'Unable to clear override';
}
