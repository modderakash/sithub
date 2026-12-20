<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp', 'withdrawid'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
app_api_user();

$bankList = [];
foreach (app_api_bank_catalog() as $id => $name) {
    if ((int)$id === 55 || (int)$id === 103) {
        continue;
    }
    $bankList[] = [
        'bankID' => (int)$id,
        'bankLogo' => '/assets/payment-icons/bank_transfer.svg',
        'bankName' => $name,
        'reserved' => '1',
    ];
}
app_api_send(['banklist' => $bankList]);
