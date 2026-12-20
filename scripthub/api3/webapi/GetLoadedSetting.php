<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/conn.php';
require_once dirname(__DIR__, 2) . '/app_core.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$payload = json_decode((string)@file_get_contents(__DIR__ . '/GetLoadedSetting.base.json'), true);
if (!is_array($payload)) {
    $payload = ['data'=>[], 'code'=>0, 'msg'=>'Succeed', 'msgCode'=>0];
}
if (!isset($payload['data']) || !is_array($payload['data'])) $payload['data'] = [];

$payload['data']['isAppDownloadPromptTextEnabled'] = app_setting_bool('pwa_enabled', true);
$payload['data']['needPopupFirstRecharge'] = false;
$payload['data']['isARPay'] = false;
$payload['data']['isRSNPay'] = false;
$payload['data']['isFinancePromptTextEnabled'] = !app_setting_bool('deposit_enabled', true) || !app_setting_bool('withdraw_enabled', true);
if ($payload['data']['isFinancePromptTextEnabled']) {
    $deposit = app_setting_bool('deposit_enabled', true) ? 'Deposit enabled' : 'Deposit temporarily disabled';
    $withdraw = app_setting_bool('withdraw_enabled', true) ? 'Withdraw enabled' : 'Withdraw temporarily disabled';
    $payload['data']['financePromptText'] = $deposit . ' · ' . $withdraw;
}
$payload['serviceNowTime'] = date('Y-m-d H:i:s');
echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
