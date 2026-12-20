<?php
/**
 * Session and same-origin guard for retained legacy admin AJAX/action scripts.
 * These scripts pre-date the unified layout, so they cannot use its form helper
 * without breaking their existing response formats.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>$secure, 'httponly'=>true, 'samesite'=>'Lax']);
    session_start();
}

if (empty($_SESSION['unohs'])) {
    http_response_code(401);
    exit('Administrator authentication required.');
}

$lastActivity = (int)($_SESSION['admin_last_activity'] ?? time());
if (time() - $lastActivity > 3600) {
    $_SESSION = [];
    session_destroy();
    http_response_code(401);
    exit('Administrator session expired.');
}
$_SESSION['admin_last_activity'] = time();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    $postedToken = (string)($_POST['csrf'] ?? '');
    $sessionToken = (string)($_SESSION['admin_csrf'] ?? '');
    $validToken = $postedToken !== '' && $sessionToken !== '' && hash_equals($sessionToken, $postedToken);
    $requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    $source = (string)($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
    $sourceHost = strtolower((string)parse_url($source, PHP_URL_HOST));
    $fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    $sameOrigin = $requestHost !== '' && (($sourceHost !== '' && hash_equals($requestHost, $sourceHost)) || ($source === '' && $fetchSite === 'same-origin'));
    if (!$validToken && !$sameOrigin) {
        http_response_code(419);
        exit('Security token expired. Refresh the admin page and try again.');
    }

    // Normalize the few legacy values interpolated by the retained game AJAX
    // helpers. Invalid input is rejected before those scripts reach SQL.
    if (isset($_POST['periodid'])) {
        $period = trim((string)$_POST['periodid']);
        if (!preg_match('/^[0-9]{1,30}$/', $period)) {
            http_response_code(422);
            exit('Invalid period.');
        }
        $_POST['periodid'] = $period;
    }
    if (isset($_POST['username'])) {
        $resultNumber = trim((string)$_POST['username']);
        if (!preg_match('/^[0-9]{1,20}$/', $resultNumber)) {
            http_response_code(422);
            exit('Invalid result.');
        }
        $_POST['username'] = $resultNumber;
    }
    if (isset($_POST['actiontype']) && !in_array((string)$_POST['actiontype'], ['getdata', 'refreshtdata'], true)) {
        http_response_code(422);
        exit('Invalid action.');
    }
}

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
