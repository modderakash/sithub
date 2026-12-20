<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$input = app_api_input();
app_api_require_signature($input);
app_api_user();

$list = [];
if (app_setting_bool('withdraw_enabled', true)) {
    $list[] = [
        'withdrawID' => 1,
        'name' => 'BANK CARD',
        'isAdd' => 0,
        'withBeforeImgUrl' => '/assets/payment-icons/bank_transfer.svg',
        'withAfterImgUrl' => '/assets/payment-icons/bank_transfer.svg',
        'recommandWithAmount' => '',
        'withdrawTip' => 'Withdraw to a bank account registered in your name.',
        'need100' => false,
    ];
    $list[] = [
        'withdrawID' => 2,
        'name' => 'UPI',
        'isAdd' => 0,
        'withBeforeImgUrl' => '/assets/payment-icons/manual_upi.svg',
        'withAfterImgUrl' => '/assets/payment-icons/manual_upi.svg',
        'recommandWithAmount' => '100,1000,5000,10000,20000,30000,40000,50000',
        'withdrawTip' => 'Use a UPI ID that belongs to you.',
        'need100' => true,
    ];
    if (app_setting_bool('payment_usdt_demo_enabled', true)) {
        $list[] = [
            'withdrawID' => 3,
            'name' => 'USDT',
            'isAdd' => 0,
            'withBeforeImgUrl' => '/assets/payment-icons/usdt_demo.svg',
            'withAfterImgUrl' => '/assets/payment-icons/usdt_demo.svg',
            'recommandWithAmount' => '',
            'withdrawTip' => 'Verify the network and wallet address before submitting.',
            'need100' => false,
        ];
    }
}

// ARPay is intentionally not advertised: this release has no configured
// external ARPay processor, so exposing it would create a dead withdrawal path.
app_api_send([
    'withdrawlist' => $list,
    'isOpenSafeGuide' => false,
    'safeGuideContent' => '',
]);
