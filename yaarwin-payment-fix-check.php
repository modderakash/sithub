<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function yaarwin_fix_body($relativePath)
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    $body = is_file($path) ? @file_get_contents($path) : false;
    return is_string($body) ? $body : '';
}

function yaarwin_fix_contains($body, $needle)
{
    return $body !== '' && strpos($body, $needle) !== false;
}

function yaarwin_fix_before($body, $first, $second)
{
    $firstPosition = strpos($body, $first);
    $secondPosition = strpos($body, $second);
    return $firstPosition !== false && $secondPosition !== false && $firstPosition < $secondPosition;
}

$helper = yaarwin_fix_body('scripthub/api/webapi/_app_api.php');
$payTypes = yaarwin_fix_body('scripthub/api/webapi/GetPayTypeName.php');
$channels = yaarwin_fix_body('scripthub/api/webapi/GetRechargeTypes.php');
$checkout = yaarwin_fix_body('pay/wepay.php');

$paymentNames = ['UPI-QR', 'Innate UPI-QR', 'PAYTM-QR', 'UPI-QR PAY'];
$paymentTypeIds = [1011, 1012, 1013, 1014];
$icons = [
    'assets/payment-icons/upi_qr.svg',
    'assets/payment-icons/innate_upi_qr.svg',
    'assets/payment-icons/paytm_qr.svg',
    'assets/payment-icons/upi_qr_pay.svg',
];

$profilesPresent = true;
foreach ($paymentNames as $index => $name) {
    $profilesPresent = $profilesPresent
        && yaarwin_fix_contains($helper, "'payTypeID' => " . $paymentTypeIds[$index])
        && yaarwin_fix_contains($helper, "'payName' => '" . $name . "'")
        && is_file(__DIR__ . '/' . $icons[$index]);
}

$checks = [
    'fourWorkingUpiProfilesPresent' => $profilesPresent,
    'profileOrderMatchesReference' => yaarwin_fix_before($helper, "'payName' => 'UPI-QR'", "'payName' => 'Innate UPI-QR'")
        && yaarwin_fix_before($helper, "'payName' => 'Innate UPI-QR'", "'payName' => 'PAYTM-QR'")
        && yaarwin_fix_before($helper, "'payName' => 'PAYTM-QR'", "'payName' => 'UPI-QR PAY'"),
    'payTypeEndpointReturnsEveryProfile' => yaarwin_fix_contains($payTypes, 'foreach (app_api_upi_public_profiles() as $profile)'),
    'selectedAliasIsPreserved' => yaarwin_fix_contains($channels, 'app_api_payment_public_profile($method, $requestedTypeId)')
        && yaarwin_fix_contains($channels, "'payTypeID' => \$profile['payTypeID']")
        && yaarwin_fix_contains($channels, "'payName' => \$profile['payName']"),
    'sameDomainCheckoutIsUsed' => yaarwin_fix_contains($channels, "\$url = \$base . (\$isUsdt ? '/pay/usdt' : '/pay/wepay');"),
    'desktopQrIsBounded' => yaarwin_fix_contains($checkout, 'width: min(100%, 320px) !important;')
        && yaarwin_fix_contains($checkout, 'max-width: 100% !important;'),
    'mobileQrIsBounded' => yaarwin_fix_contains($checkout, 'width: min(100%, 290px) !important;'),
    'horizontalOverflowIsBlocked' => yaarwin_fix_contains($checkout, 'overflow-x: hidden;'),
];

$ready = true;
foreach ($checks as $check) {
    $ready = $ready && $check;
}

echo json_encode([
    'build' => '20260730-yaarwin-payment-qr-names-fix',
    'ready' => $ready,
    'paymentTypes' => [
        ['payID' => 1, 'payTypeID' => 1011, 'payName' => 'UPI-QR'],
        ['payID' => 1, 'payTypeID' => 1012, 'payName' => 'Innate UPI-QR'],
        ['payID' => 1, 'payTypeID' => 1013, 'payName' => 'PAYTM-QR'],
        ['payID' => 1, 'payTypeID' => 1014, 'payName' => 'UPI-QR PAY'],
    ],
    'checkoutRoute' => '/pay/wepay',
    'qrMaximumDesktopWidth' => 320,
    'qrMaximumMobileWidth' => 290,
    'checks' => $checks,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
