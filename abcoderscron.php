<?php
require_once __DIR__ . '/cron_guard.php';
$appConfig = require __DIR__ . '/config/app.php';
$appBaseUrl = rtrim((string)$appConfig['base_url'], '/');
$cronSecret = trim((string)(getenv('CRON_SECRET') ?: ''));
if (strlen($cronSecret) < 24 || !filter_var($appBaseUrl, FILTER_VALIDATE_URL)) {
    $configurationMessage = 'Set APP_URL and a CRON_SECRET of at least 24 characters before running this dispatcher.';
    if (PHP_SAPI === 'cli') fwrite(STDERR, $configurationMessage . PHP_EOL); else error_log($configurationMessage);
    exit(1);
}
// Log the start time of the cron
echo "Cron started at: " . date('Y-m-d H:i:s') . PHP_EOL;

// Define tasks and their execution intervals
$tasks = [
    [
        'url' => $appBaseUrl . '/niyamitakelasa_aidudi.php',
        'every' => 1,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_aidudi_funf.php',
        'every' => 5,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_funf.php',
        'every' => 5,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_kemuru_drei.php',
        'every' => 3,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_kemuru_funf.php',
        'every' => 5,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_kemuru_zehn.php',
        'every' => 10,
    ], 
    [
        'url' => $appBaseUrl . '/niyamitakelasa_aidudi_drei.php',
        'every' => 3,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa.php',
        'every' => 1,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_kemuru.php',
        'every' => 1,
    ],
    [
        'url' => $appBaseUrl . '/niyamitakelasa_drei.php',
        'every' => 3,
    ],
];

// Execute each task
$minute = (int)date('i');
$context = stream_context_create(['http'=>[
    'method'=>'GET', 'timeout'=>25, 'ignore_errors'=>true,
    'header'=>"Authorization: Bearer " . $cronSecret . "\r\nAccept: text/plain\r\n",
]]);
foreach ($tasks as $task) {
    $every = max(1, (int)$task['every']);
    if ($minute % $every !== 0) continue;
    $output = @file_get_contents($task['url'], false, $context);
    echo "Executed: {$task['url']} | Response: " . ($output === false ? 'request failed' : trim($output)) . PHP_EOL;
}

// Log the end time
echo "Cron finished at: " . date('Y-m-d H:i:s') . PHP_EOL;
?>
