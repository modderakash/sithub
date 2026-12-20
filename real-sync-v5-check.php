<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function real_sync_probe($url)
{
    $body = false;
    $status = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json, text/plain, */*',
                'Referer: https://www.lottery7uuu.com/'
            ),
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/150.0.0.0 Safari/537.36'
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create(array('http'=>array(
            'timeout'=>8,
            'follow_location'=>1,
            'max_redirects'=>2,
            'header'=>"Accept: application/json, text/plain, */*\r\nReferer: https://www.lottery7uuu.com/\r\n"
        )));
        $body = @file_get_contents($url, false, $context);
        $status = is_string($body) && $body !== '' ? 200 : 0;
    }
    $json = is_string($body) ? json_decode($body, true) : null;
    return array('status'=>$status, 'json'=>is_array($json) ? $json : null);
}

function real_sync_moto_rank_valid($premium)
{
    $rank = array_map('intval', explode(',', (string)$premium));
    sort($rank);
    return $rank === range(1, 10);
}

function real_sync_png_check($relativePath, $expectedWidth, $expectedHeight)
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    $size = is_file($path) ? @getimagesize($path) : false;
    return array(
        'path'=>'/' . ltrim($relativePath, '/'),
        'exists'=>is_file($path),
        'width'=>is_array($size) ? (int)$size[0] : 0,
        'height'=>is_array($size) ? (int)$size[1] : 0,
        'valid'=>is_array($size) &&
            (int)$size[0] === (int)$expectedWidth &&
            (int)$size[1] === (int)$expectedHeight
    );
}

$ts = (string) floor(microtime(true) * 1000);
$motoBase = 'https://draw.ar-lottery01.com/MotoRace/MotoRace_1M';
$motoCurrent = real_sync_probe($motoBase . '.json?ts=' . $ts);
$motoHistory = real_sync_probe($motoBase . '/GetHistoryIssuePage.json?pageNo=1&pageSize=10&ts=' . $ts);
$motoHistoryData = is_array($motoHistory['json']['data'] ?? null) ? $motoHistory['json']['data'] : array();
$motoHistoryList = is_array($motoHistoryData['list'] ?? null) ? array_slice($motoHistoryData['list'], 0, 10) : array();
$motoFirst = is_array($motoHistoryList[0] ?? null) ? $motoHistoryList[0] : array();

$assetChecks = array(
    'mainScene'=>real_sync_png_check('assets/png/main_bg-5Ijt44_b.png', 1125, 483),
    'startTrack'=>real_sync_png_check('assets/png/track3_1-CeukRGOr.png', 750, 322),
    'raceTrack'=>real_sync_png_check('assets/png/track_1-D57Z9Mu7.png', 750, 322),
    'podiumScene'=>real_sync_png_check('assets/png/podium_bg-DsM2oJc3.png', 750, 322),
    'bikeSheet'=>real_sync_png_check('assets/png/car-CzVc0EDf.png', 128, 910)
);
$assetsReady = true;
foreach ($assetChecks as $assetCheck) {
    if (empty($assetCheck['valid'])) {
        $assetsReady = false;
        break;
    }
}

echo json_encode(array(
    'build'=>'20260729-real-sync-v5-moto-official-assets',
    'sameOriginApiRoute'=>'/api-live-v4',
    'sameOriginDrawRoute'=>'/draw-live-v4',
    'manualResultControl'=>false,
    'motoRace'=>array(
        'reachable'=>$motoCurrent['status'] >= 200 && $motoCurrent['status'] < 300 &&
            $motoHistory['status'] >= 200 && $motoHistory['status'] < 300,
        'currentHttpStatus'=>(int)$motoCurrent['status'],
        'historyHttpStatus'=>(int)$motoHistory['status'],
        'currentIssue'=>(string)($motoCurrent['json']['current']['issueNumber'] ?? ''),
        'historyFirstIssue'=>(string)($motoFirst['issueNumber'] ?? ''),
        'historyRows'=>count($motoHistoryList),
        'rankIsPermutation'=>real_sync_moto_rank_valid($motoFirst['premium'] ?? ''),
        'assets'=>array(
            'ready'=>$assetsReady,
            'cacheVersion'=>'moto-official-v5',
            'checks'=>$assetChecks
        )
    )
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
