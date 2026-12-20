<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body) || $body[$field] === null) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
app_api_user();

$typeList = [
    ['type'=>0, 'typeName'=>'Bet amount reduced', 'typeNameCode'=>'8000'],
    ['type'=>1, 'typeName'=>'Agency commission / salary', 'typeNameCode'=>'8001'],
    ['type'=>2, 'typeName'=>'Jackpot increase', 'typeNameCode'=>'8002'],
    ['type'=>3, 'typeName'=>'Red envelope', 'typeNameCode'=>'8003'],
    ['type'=>4, 'typeName'=>'Recharge increase', 'typeNameCode'=>'8004'],
    ['type'=>5, 'typeName'=>'Withdrawal reduction', 'typeNameCode'=>'8005'],
    ['type'=>7, 'typeName'=>'Daily check-in', 'typeNameCode'=>'8007'],
    ['type'=>10, 'typeName'=>'Recharge gift', 'typeNameCode'=>'8010'],
    ['type'=>11, 'typeName'=>'Manual recharge', 'typeNameCode'=>'8011'],
    ['type'=>12, 'typeName'=>'Sign up reward', 'typeNameCode'=>'8012'],
    ['type'=>14, 'typeName'=>'First deposit bonus', 'typeNameCode'=>'8014'],
    ['type'=>20, 'typeName'=>'Invite bonus', 'typeNameCode'=>'8020'],
    ['type'=>21, 'typeName'=>'Game transfer in', 'typeNameCode'=>'8021'],
    ['type'=>22, 'typeName'=>'Game transfer out', 'typeNameCode'=>'8022'],
    ['type'=>29, 'typeName'=>'VIP member upgrade package', 'typeNameCode'=>'8029'],
    ['type'=>30, 'typeName'=>'Monthly rewards for VIP members', 'typeNameCode'=>'8030'],
    ['type'=>102, 'typeName'=>'Betting rebate', 'typeNameCode'=>'8102'],
    ['type'=>119, 'typeName'=>'Turntable award', 'typeNameCode'=>'8119'],
    ['type'=>130, 'typeName'=>'Invitation wheel reward', 'typeNameCode'=>'8130'],
];

app_api_send(['typeList'=>$typeList]);
