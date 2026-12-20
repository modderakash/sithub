<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function v6_file_contains($path, $needle)
{
    $body = is_file($path) ? @file_get_contents($path) : false;
    return is_string($body) && strpos($body, $needle) !== false;
}

function v6_png_check($relativePath, $expectedWidth, $expectedHeight)
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    $size = is_file($path) ? @getimagesize($path) : false;
    return array(
        'path' => '/' . ltrim($relativePath, '/'),
        'valid' => is_array($size)
            && (int) $size[0] === (int) $expectedWidth
            && (int) $size[1] === (int) $expectedHeight
    );
}

$config = include __DIR__ . '/saas_lottery/config_live_v4.php';
$games = is_array($config['games'] ?? null) ? $config['games'] : array();
$gameRoutes = array();
foreach ($games as $gameCode => $game) {
    $lottery = (string) ($game['lottery'] ?? '');
    $gameRoutes[$gameCode] = '/#/saasLottery/' . $lottery
        . '?gameCode=' . rawurlencode($gameCode)
        . '&lottery=' . rawurlencode($lottery);
}

$indexPath = __DIR__ . '/index.html';
$coreBundlePath = __DIR__ . '/assets/js/index-C5pt7ueH.js';
$gameUrlPath = __DIR__ . '/scripthub/api/webapi/GetGameUrl.php';
$checks = array(
    'v6IndexCacheKey' => v6_file_contains($indexPath, 'real-sync-v8-moto-css'),
    'v6CoreCacheGraph' => v6_file_contains($coreBundlePath, 'real-sync-v8-moto-css'),
    'backendReturnsExactGameRoute' => v6_file_contains($gameUrlPath, '#/saasLottery/'),
    'backendUsesPublicReturnOrigin' => v6_file_contains($gameUrlPath, 'game_url_public_origin'),
    'frontendUsesRequestedGameCode' => v6_file_contains($coreBundlePath, 'W?.gameCode||new URLSearchParams'),
    'frontendHasHashFallback' => v6_file_contains($coreBundlePath, 'le.hash.split("?")')
);

$assetChecks = array(
    'mainScene' => v6_png_check('assets/png/main_bg-5Ijt44_b.png', 1125, 483),
    'startTrack' => v6_png_check('assets/png/track3_1-CeukRGOr.png', 750, 322),
    'raceTrack' => v6_png_check('assets/png/track_1-D57Z9Mu7.png', 750, 322),
    'podiumScene' => v6_png_check('assets/png/podium_bg-DsM2oJc3.png', 750, 322),
    'bikeSheet' => v6_png_check('assets/png/car-CzVc0EDf.png', 128, 910)
);

$ready = count($gameRoutes) > 0;
foreach ($checks as $check) {
    $ready = $ready && $check;
}
foreach ($assetChecks as $assetCheck) {
    $ready = $ready && !empty($assetCheck['valid']);
}

echo json_encode(array(
    'build' => '20260729-real-sync-v8-moto-css',
    'ready' => $ready,
    'manualResultControl' => false,
    'sameOriginApiRoute' => '/api-live-v4',
    'sameOriginDrawRoute' => '/draw-live-v4',
    'checks' => $checks,
    'gameRoutes' => $gameRoutes,
    'motoOfficialAssets' => $assetChecks
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
