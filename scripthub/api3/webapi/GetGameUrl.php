<?php
require_once '../../conn.php';
require_once '../../functions2.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Kolkata');

function game_url_reply($data, $code, $msg, $msgCode, $status = 200)
{
    http_response_code($status);
    echo json_encode(array(
        'data' => $data,
        'code' => $code,
        'msg' => $msg,
        'msgCode' => $msgCode,
        'serviceNowTime' => date('Y-m-d H:i:s')
    ), JSON_UNESCAPED_SLASHES);
    exit;
}

function game_url_normalize_origin($value)
{
    $parts = @parse_url(trim((string) $value));
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
        return '';
    }

    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'https' && $scheme !== 'http') {
        return '';
    }

    $host = strtolower((string) $parts['host']);
    if ($host === '' || !preg_match('/^[a-z0-9.-]+$/', $host)) {
        return '';
    }

    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    return $scheme . '://' . $host . $port;
}

function game_url_public_origin($body)
{
    $requestOrigin = game_url_normalize_origin($_SERVER['HTTP_ORIGIN'] ?? '');
    $returnOrigin = game_url_normalize_origin($body['returnUrl'] ?? '');

    // When the API is served from a separate host, only trust returnUrl when
    // the browser's Origin header confirms the exact same public origin.
    if ($requestOrigin !== '' && $returnOrigin !== '' && hash_equals($requestOrigin, $returnOrigin)) {
        return $returnOrigin;
    }

    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $scheme = ($forwardedProto === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'))
        ? 'https'
        : 'http';
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    return $scheme . '://' . ($host !== '' ? $host : 'localhost');
}

function game_url_lottery_route($gameCode)
{
    $configPath = dirname(__DIR__, 3) . '/saas_lottery/config_live_v4.php';
    $config = is_file($configPath) ? include $configPath : array();
    $games = is_array($config) && isset($config['games']) && is_array($config['games'])
        ? $config['games']
        : array();

    if (!isset($games[$gameCode]) || !is_array($games[$gameCode])) {
        return null;
    }

    $lottery = (string) ($games[$gameCode]['lottery'] ?? '');
    if ($lottery === '' || !preg_match('/^[A-Za-z0-9]+$/', $lottery)) {
        return null;
    }

    return array(
        'gameCode' => $gameCode,
        'lottery' => $lottery
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    game_url_reply(null, 11, 'Method not allowed', 12, 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body) || ($body['vendorCode'] ?? '') !== 'ARLottery') {
    game_url_reply(null, 7, 'Param is Invalid', 6);
}

$gameCode = trim((string) ($body['gameCode'] ?? ''));
$route = $gameCode !== '' ? game_url_lottery_route($gameCode) : null;
if ($gameCode !== '' && $route === null) {
    game_url_reply(null, 7, 'Param is Invalid', 6);
}

$providedSignature = strtoupper((string) ($body['signature'] ?? ''));
$signed = $body;
unset($signed['signature'], $signed['timestamp']);
foreach ($signed as $key => $value) {
    if (is_array($value) || is_object($value) || $value === null || $value === '') {
        unset($signed[$key]);
    }
}
ksort($signed, SORT_STRING);
$expectedSignature = strtoupper(md5(json_encode($signed, JSON_UNESCAPED_SLASHES)));
if ($providedSignature === '' || !hash_equals($expectedSignature, $providedSignature)) {
    game_url_reply(null, 5, 'Wrong signature', 3);
}

$header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if (!preg_match('/^Bearer\s+(.+)$/i', trim((string) $header), $matches)) {
    game_url_reply(null, 4, 'No operation permission', 2, 401);
}
$token = trim($matches[1]);
$verified = @json_decode(is_jwt_valid($token), true);
$userId = isset($verified['payload']['id']) ? (int) $verified['payload']['id'] : 0;
if (!is_array($verified) || ($verified['status'] ?? '') !== 'Success' || $userId < 1) {
    game_url_reply(null, 4, 'No operation permission', 2, 401);
}

$stmt = $conn->prepare('SELECT id FROM shonu_subjects WHERE id = ? AND akshinak = ? LIMIT 1');
$stmt->bind_param('is', $userId, $token);
$stmt->execute();
$result = $stmt->get_result();
$active = $result && $result->num_rows === 1;
$stmt->close();
if (!$active) {
    game_url_reply(null, 4, 'No operation permission', 2, 401);
}

$language = preg_replace('/[^A-Za-z-]/', '', (string) ($body['language'] ?? 'en')) ?: 'en';
$origin = game_url_public_origin($body);
$url = $origin . '/?Token=' . rawurlencode($token)
    . '&Skin=blackGoldStyle'
    . '&Lang=' . rawurlencode($language);

if ($route !== null) {
    $url .= '#/saasLottery/' . rawurlencode($route['lottery'])
        . '?gameCode=' . rawurlencode($route['gameCode'])
        . '&lottery=' . rawurlencode($route['lottery']);
}

game_url_reply(array('url' => $url, 'returnType' => 1), 0, 'Succeed', 0);
