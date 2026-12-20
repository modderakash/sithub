<?php
require_once __DIR__ . '/cron_guard.php';
date_default_timezone_set('Asia/Kolkata');

function waitForFiveMinutes() {
    while (true) {
        $currentMinute = date('i');
        $currentSecond = date('s');
        
        $nextIntervalMinute = ceil(($currentMinute + 1) / 5) * 5;
        $secondsUntilNextInterval = ($nextIntervalMinute * 60) - ($currentMinute * 60 + $currentSecond);
        
        usleep($secondsUntilNextInterval * 1000000);
        
        $currentMinute = date('i');
        $currentSecond = date('s');
        if ($currentSecond == '00' && $currentMinute % 5 == 0) {
            break;
        }
    }
}

waitForFiveMinutes();

include("serive/samparka.php");
include("nayakaphalitansa_mulaka_unohs_funf.php");

// UTC-based Period ID (WinGo 5M: interval=300s, code=100030)
$_now_utc       = time();
$_interval      = 300;
$_dayStart      = (int)strtotime(gmdate('Y-m-d', $_now_utc) . ' 00:00:00 UTC');
$_seq           = (int)floor(($_now_utc - $_dayStart) / $_interval) + 1;
$currentDate    = gmdate('Ymd', $_now_utc);
$uniqueSequence = str_pad($_seq, 3, '0', STR_PAD_LEFT);

$bartamankalakrama = $currentDate . "100030" . $uniqueSequence;

$tarika = date('Y-m-d H:i:s');

$dekhakalakrama = mysqli_query($conn, "select atadaaidi from `gelluonduhogu_funf` order by kramasankhye desc limit 1");
$kaladhadi = mysqli_num_rows($dekhakalakrama);
$kalakramadhadi = mysqli_fetch_array($dekhakalakrama);

if ($kaladhadi == null) {
    $tathya = mysqli_query($conn, "INSERT INTO `gelluonduhogu_funf` (`atadaaidi`,`dinankavannuracisi`) VALUES ('" . $bartamankalakrama . "','" . $tarika . "')");
} else if ($bartamankalakrama > $kalakramadhadi['atadaaidi']) {
    $katiba = mysqli_query($conn, "TRUNCATE TABLE `gelluonduhogu_funf`");
    $tathya = mysqli_query($conn, "INSERT INTO `gelluonduhogu_funf` (`atadaaidi`,`dinankavannuracisi`) VALUES ('" . $bartamankalakrama . "','" . $tarika . "')");
} else {
    $tathya = mysqli_query($conn, "INSERT INTO `gelluonduhogu_funf` (`atadaaidi`,`dinankavannuracisi`) VALUES ('" . $bartamankalakrama . "','" . $tarika . "')");
}

// $safa_shonu = mysqli_query($conn, "UPDATE hastacalita_phalitansa_funf SET sthiti='0'");
?>