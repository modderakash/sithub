<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function v7_file_body($path)
{
    $body = is_file($path) ? @file_get_contents($path) : false;
    return is_string($body) ? $body : '';
}

function v7_contains($body, $needle)
{
    return $body !== '' && strpos($body, $needle) !== false;
}

function v7_lacks($body, $needle)
{
    return $body !== '' && strpos($body, $needle) === false;
}

function v7_png_check($relativePath, $expectedWidth, $expectedHeight)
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

$indexBody = v7_file_body(__DIR__ . '/index.html');
$coreBody = v7_file_body(__DIR__ . '/assets/js/index-C5pt7ueH.js');
$gameUrlBody = v7_file_body(__DIR__ . '/scripthub/api/webapi/GetGameUrl.php');
$motoBundles = array(
    'primary' => v7_file_body(__DIR__ . '/assets/js/index-DIKjozqC.js'),
    'alternate' => v7_file_body(__DIR__ . '/assets/js/index-BENerEef.js')
);

$checks = array(
    'v7IndexCacheKey' => v7_contains($indexBody, 'real-sync-v8-moto-css'),
    'v7CoreCacheGraph' => v7_contains($coreBody, 'real-sync-v8-moto-css'),
    'backendReturnsExactGameRoute' => v7_contains($gameUrlBody, '#/saasLottery/'),
    'backendUsesPublicReturnOrigin' => v7_contains($gameUrlBody, 'game_url_public_origin'),
    'frontendUsesRequestedGameCode' => v7_contains($coreBody, 'W?.gameCode||new URLSearchParams'),
    'frontendHasHashFallback' => v7_contains($coreBody, 'le.hash.split("?")')
);

$motoBundleChecks = array();
foreach ($motoBundles as $name => $body) {
    $motoBundleChecks[$name] = array(
        'present' => $body !== '',
        'cacheKey' => v7_contains($body, 'real-sync-v8-moto-css'),
        'spriteSheetLoadSyntax' => v7_contains($body, 'await D.load("sc")'),
        'noMalformedLoadCall' => v7_lacks($body, 'load(?v='),
        'manifestLookupKeysMatch' =>
            v7_contains($body, '"../assets/json/car.json":')
            && v7_contains($body, '"../assets/json/man.json":')
            && v7_contains($body, '"../assets/json/moto.json":')
            && v7_contains($body, '"../assets/json/motoR.json":')
            && v7_contains($body, '"../assets/json/number.json":')
            && v7_contains($body, '"../assets/json/sc.json":'),
        'noCacheQueryInManifestKeys' => v7_lacks($body, '.json?v=moto-official-v5":')
    );
}

$assetChecks = array(
    'mainScene' => v7_png_check('assets/png/main_bg-5Ijt44_b.png', 1125, 483),
    'startTrack' => v7_png_check('assets/png/track3_1-CeukRGOr.png', 750, 322),
    'raceTrack' => v7_png_check('assets/png/track_1-D57Z9Mu7.png', 750, 322),
    'podiumScene' => v7_png_check('assets/png/podium_bg-DsM2oJc3.png', 750, 322),
    'bikeSheet' => v7_png_check('assets/png/car-CzVc0EDf.png', 128, 910)
);

$ready = count($gameRoutes) > 0;
foreach ($checks as $check) {
    $ready = $ready && $check;
}
foreach ($motoBundleChecks as $bundleChecks) {
    foreach ($bundleChecks as $check) {
        $ready = $ready && $check;
    }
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
    'motoBundles' => $motoBundleChecks,
    'gameRoutes' => $gameRoutes,
    'motoOfficialAssets' => $assetChecks
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
