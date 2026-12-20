<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
app_api_user();

$types = [];
if (app_setting_bool('deposit_enabled', true)) {
    $upi = null;
    if (app_setting_bool('payment_manual_upi_enabled', true)) {
        $upi = app_api_payment_method('manual_upi');
    }
    if (!$upi && app_setting_bool('payment_qr_enabled', true)) {
        $upi = app_api_payment_method('qr_deposit');
    }
    if ($upi) {
        foreach (app_api_upi_public_profiles() as $profile) {
            $types[] = [
                'payID' => $profile['payID'],
                'payTypeID' => $profile['payTypeID'],
                'payName' => $profile['payName'],
                'paySysName' => $profile['paySysName'],
                'payNameUrl' => $profile['payNameUrl'],
                'payNameUrl2' => $profile['payNameUrl2'],
                'minPrice' => (float)$upi['min_amount'],
                'maxPrice' => (float)$upi['max_amount'],
                'scope' => implode('|', app_api_payment_quick_amounts($upi)),
                'typeName' => $profile['typeName'],
                'typeNameCode' => $profile['typeNameCode'],
                'maxRechargeRifts' => 0.0,
                'sort' => $profile['sort'],
                'vipRechargeRate' => 0.0,
                'quickConfig' => [],
            ];
        }
    }

    $usdt = app_setting_bool('payment_usdt_demo_enabled', true) ? app_api_payment_method('usdt_demo') : null;
    if ($usdt) {
        $profile = app_api_payment_public_profile($usdt);
        $types[] = [
            'payID' => $profile['payID'],
            'payTypeID' => $profile['payTypeID'],
            'payName' => $profile['payName'],
            'paySysName' => $profile['paySysName'],
            'payNameUrl' => $profile['payNameUrl'],
            'payNameUrl2' => $profile['payNameUrl2'],
            'minPrice' => (float)$usdt['min_amount'],
            'maxPrice' => (float)$usdt['max_amount'],
            'scope' => implode('|', app_api_payment_quick_amounts($usdt, true)),
            'typeName' => $profile['typeName'],
            'typeNameCode' => $profile['typeNameCode'],
            'maxRechargeRifts' => 0.0,
            'sort' => $profile['sort'],
            'vipRechargeRate' => 0.0,
            'quickConfig' => [],
        ];
    }
}
usort($types, static function (array $a, array $b): int {
    return ((int)$b['sort']) <=> ((int)$a['sort']);
});
app_api_send(['typelist' => $types]);
