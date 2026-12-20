<?php
header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
header('Content-Type: application/json; charset=utf-8');
header('Strict-Transport-Security: max-age=31536000');
$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
$allowed = array_filter(array_map('trim', explode(',', (string)getenv('APP_ALLOWED_ORIGINS'))));
if ($origin !== '' && (($originHost !== '' && $requestHost !== '' && hash_equals($requestHost, $originHost)) || in_array($origin, $allowed, true))) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
date_default_timezone_set('Asia/Kolkata');
http_response_code(404);
echo json_encode([
    'code' => 11,
    'msg' => 'Url is not exist',
    'msgCode' => 5,
    'serviceNowTime' => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
