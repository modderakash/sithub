<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function v8_body($relativePath)
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    $body = is_file($path) ? @file_get_contents($path) : false;
    return is_string($body) ? $body : '';
}

function v8_contains($body, $needle)
{
    return $body !== '' && strpos($body, $needle) !== false;
}

function v8_lacks($body, $needle)
{
    return $body !== '' && strpos($body, $needle) === false;
}

function v8_file_check($relativePath, $minimumBytes)
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    $bytes = is_file($path) ? (int) @filesize($path) : 0;

    return array(
        'path' => '/' . ltrim($relativePath, '/'),
        'bytes' => $bytes,
        'valid' => $bytes >= (int) $minimumBytes
    );
}

$indexBody = v8_body('index.html');
$primaryCore = v8_body('assets/js/index-C5pt7ueH.js');
$alternateCore = v8_body('assets/js/index-DO1iGk86.js');
$primaryMoto = v8_body('assets/js/index-DIKjozqC.js');
$alternateMoto = v8_body('assets/js/index-BENerEef.js');
$gameUrlBody = v8_body('scripthub/api/webapi/GetGameUrl.php');
$querySafeCssTest = 'c.split("?")[0].endsWith(".css")';

$checks = array(
    'v8IndexCacheKey' => v8_contains($indexBody, 'real-sync-v8-moto-css'),
    'v8PrimaryCacheGraph' => v8_contains($primaryCore, 'real-sync-v8-moto-css'),
    'v8AlternateCacheGraph' => v8_contains($alternateCore, 'real-sync-v8-moto-css'),
    'primaryQuerySafeCssLoader' => v8_contains($primaryCore, $querySafeCssTest),
    'alternateQuerySafeCssLoader' => v8_contains($alternateCore, $querySafeCssTest),
    'primaryOldCssDetectionRemoved' => v8_lacks($primaryCore, 'const u=c.endsWith(".css")'),
    'alternateOldCssDetectionRemoved' => v8_lacks($alternateCore, 'const u=c.endsWith(".css")'),
    'primaryMotoSyntaxFixed' => v8_contains($primaryMoto, 'await D.load("sc")')
        && v8_lacks($primaryMoto, 'load(?v='),
    'alternateMotoSyntaxFixed' => v8_contains($alternateMoto, 'await D.load("sc")')
        && v8_lacks($alternateMoto, 'load(?v='),
    'primaryManifestKeysFixed' => v8_contains($primaryMoto, '"../assets/json/sc.json":')
        && v8_lacks($primaryMoto, '.json?v=moto-official-v5":'),
    'alternateManifestKeysFixed' => v8_contains($alternateMoto, '"../assets/json/sc.json":')
        && v8_lacks($alternateMoto, '.json?v=moto-official-v5":'),
    'backendReturnsExactGameRoute' => v8_contains($gameUrlBody, '#/saasLottery/'),
    'backendUsesPublicReturnOrigin' => v8_contains($gameUrlBody, 'game_url_public_origin')
);

$cssFiles = array(
    'app' => v8_file_check('assets/css/index-D4qnfreC.css', 300000),
    'motoShared' => v8_file_check('assets/css/main-Cfm_aJy7.css', 50000),
    'resultItem' => v8_file_check('assets/css/ResultItem-DbfjIPmd.css', 5000),
    'changLong' => v8_file_check('assets/css/ChangLong-DBiKar8W.css', 500),
    'motoPage' => v8_file_check('assets/css/index-BSGghs24.css', 30000)
);

$ready = true;
foreach ($checks as $check) {
    $ready = $ready && $check;
}
foreach ($cssFiles as $cssFile) {
    $ready = $ready && !empty($cssFile['valid']);
}

echo json_encode(array(
    'build' => '20260729-real-sync-v8-moto-css',
    'ready' => $ready,
    'manualResultControl' => false,
    'sameOriginApiRoute' => '/api-live-v4',
    'sameOriginDrawRoute' => '/draw-live-v4',
    'checks' => $checks,
    'motoCssFiles' => $cssFiles
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
