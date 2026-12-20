<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
$https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
$host = preg_replace('/[^A-Za-z0-9.\\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
$origin = ($https ? 'https://' : 'http://') . $host;
app_api_send($host === '' ? [] : [base64_encode($origin)]);
