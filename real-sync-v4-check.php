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

$ts = (string) floor(microtime(true) * 1000);
$base = 'https://draw.ar-lottery01.com/WinGo/WinGo_30S';
$current = real_sync_probe($base . '.json?ts=' . $ts);
$history = real_sync_probe($base . '/GetHistoryIssuePage.json?pageNo=1&pageSize=10&ts=' . $ts);
$historyData = is_array($history['json']['data'] ?? null) ? $history['json']['data'] : array();
$historyList = is_array($historyData['list'] ?? null) ? array_slice($historyData['list'], 0, 10) : array();
$motoBase = 'https://draw.ar-lottery01.com/MotoRace/MotoRace_1M';
$motoCurrent = real_sync_probe($motoBase . '.json?ts=' . $ts);
$motoHistory = real_sync_probe($motoBase . '/GetHistoryIssuePage.json?pageNo=1&pageSize=10&ts=' . $ts);
$motoHistoryData = is_array($motoHistory['json']['data'] ?? null) ? $motoHistory['json']['data'] : array();
$motoHistoryList = is_array($motoHistoryData['list'] ?? null) ? array_slice($motoHistoryData['list'], 0, 10) : array();
$motoFirst = is_array($motoHistoryList[0] ?? null) ? $motoHistoryList[0] : array();

echo json_encode(array(
    'build'=>'20260729-real-sync-v4-moto',
    'sameOriginApiRoute'=>'/api-live-v4',
    'sameOriginDrawRoute'=>'/draw-live-v4',
    'manualResultControl'=>false,
    'historyContract'=>array('rowsPerPage'=>10, 'totalPage'=>50, 'totalCount'=>500),
    'provider'=>array(
        'reachable'=>$current['status'] >= 200 && $current['status'] < 300 && $history['status'] >= 200 && $history['status'] < 300,
        'currentHttpStatus'=>(int)$current['status'],
        'historyHttpStatus'=>(int)$history['status'],
        'currentIssue'=>(string)($current['json']['current']['issueNumber'] ?? ''),
        'historyFirstIssue'=>(string)($historyList[0]['issueNumber'] ?? ''),
        'historyRows'=>count($historyList),
        'totalPage'=>50,
        'totalCount'=>500
    ),
    'motoRace'=>array(
        'reachable'=>$motoCurrent['status'] >= 200 && $motoCurrent['status'] < 300 && $motoHistory['status'] >= 200 && $motoHistory['status'] < 300,
        'currentHttpStatus'=>(int)$motoCurrent['status'],
        'historyHttpStatus'=>(int)$motoHistory['status'],
        'currentIssue'=>(string)($motoCurrent['json']['current']['issueNumber'] ?? ''),
        'historyFirstIssue'=>(string)($motoFirst['issueNumber'] ?? ''),
        'historyRows'=>count($motoHistoryList),
        'rankIsPermutation'=>real_sync_moto_rank_valid($motoFirst['premium'] ?? '')
    )
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
