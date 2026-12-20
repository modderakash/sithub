<?php
/**
 * Runtime application URL helper.
 * Set APP_URL in cPanel/environment for cron jobs and gateway callbacks.
 * Web requests automatically fall back to the current host.
 */
$envUrl = trim((string)(getenv('APP_URL') ?: ''));
if ($envUrl !== '') {
    $baseUrl = rtrim($envUrl, '/');
} else {
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '') {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $baseUrl = ($https ? 'https' : 'http') . '://' . $host;
    } else {
        $baseUrl = 'http://127.0.0.1';
    }
}
return ['base_url' => $baseUrl];
