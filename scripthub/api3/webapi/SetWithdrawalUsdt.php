<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['bankid', 'codeType', 'language', 'random', 'signature', 'timestamp', 'usdtRemarkName', 'usdtaddress'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];
$address = trim((string)$body['usdtaddress']);
$remark = trim((string)$body['usdtRemarkName']);
$bankId = (int)$body['bankid'];
$codeType = (int)$body['codeType'];
if (!preg_match('/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address) || app_api_text_length($remark) < 2 || app_api_text_length($remark) > 100 || preg_match('/[\\x00-\\x1F\\x7F]/', $remark)) {
    app_api_send(null, 7, 'Enter a valid TRC20 address', 200, 6);
}
if (!app_setting_bool('payment_usdt_demo_enabled', true)) {
    app_api_send(null, 12, 'USDT withdrawals are temporarily disabled', 200, 12);
}
if (!app_table_exists('khate')) {
    app_api_send(null, 8, 'USDT account service is unavailable', 503, 8);
}

try {
    $duplicate = $conn->prepare('SELECT shonu FROM khate WHERE byabaharkarta=? AND khatesankhye=? LIMIT 1');
    if ($duplicate) {
        $duplicate->bind_param('is', $userId, $address);
        $duplicate->execute();
        $duplicate->store_result();
        $exists = $duplicate->num_rows > 0;
        $duplicate->close();
        if ($exists) {
            app_api_send(null, 1, 'This TRC20 address is already linked', 200, 6);
        }
    }
    $bankId = $bankId > 0 ? $bankId : 55;
    $bankName = 'TRC20';
    $blank = '';
    $status = 1;
    $stmt = $conn->prepare('INSERT INTO khate (byabaharkarta,khatesankhye,khatakrama,phalanubhavi,kodprakara,daka,kod,khatehesaru,duravani,sthiti) VALUES (?,?,?,?,?,?,?,?,?,?)');
    if (!$stmt) {
        throw new RuntimeException('USDT address could not be saved.');
    }
    $stmt->bind_param('isisissssi', $userId, $address, $bankId, $remark, $codeType, $blank, $blank, $bankName, $blank, $status);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('USDT address could not be saved.');
    }
    $id = (int)$stmt->insert_id;
    $stmt->close();
    app_audit('user#' . $userId, 'usdt_address_linked', 'usdt_address', (string)$id);
    app_api_send(['bid' => $id, 'network' => 'TRC20']);
} catch (Throwable $error) {
    error_log('[SetWithdrawalUsdt] ' . $error->getMessage());
    app_api_send(null, 8, 'USDT address could not be saved', 500, 8);
}
