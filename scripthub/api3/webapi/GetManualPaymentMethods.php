<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
app_api_user();
if (!app_setting_bool('manual_deposit_enabled', true) || !app_setting_bool('deposit_enabled', true) || !app_table_exists('app_payment_methods')) {
    app_api_send(['list' => []]);
}

$list = [];
$result = $conn->query('SELECT code,name,method_type,min_amount,max_amount,instructions,config_json FROM app_payment_methods WHERE enabled=1 ORDER BY sort_order,id');
if (!$result) {
    app_api_send(null, 8, 'Unable to load payment methods', 503, 8);
}
while ($row = $result->fetch_assoc()) {
    $row['min_amount'] = (float)$row['min_amount'];
    $row['max_amount'] = (float)$row['max_amount'];
    $row['config'] = json_decode((string)($row['config_json'] ?: '{}'), true) ?: [];
    unset($row['config_json']);
    $list[] = $row;
}
app_api_send(['list' => $list]);
