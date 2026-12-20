<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
http_response_code(404);
echo json_encode([
    'data' => null,
    'code' => 12,
    'msg' => 'This feature is unavailable in the current installation',
    'msgCode' => 12,
    'serviceNowTime' => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
