<?php
/** Allow settlement and maintenance jobs only from PHP CLI or a signed cron request. */
if (PHP_SAPI !== 'cli') {
    $secret = trim((string)(getenv('CRON_SECRET') ?: ''));
    $header = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    $provided = preg_match('/^Bearer\s+(.+)$/i', $header, $match) ? trim((string)$match[1]) : '';
    if (strlen($secret) < 24 || $provided === '' || !hash_equals($secret, $provided)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        exit('Not found');
    }
}
