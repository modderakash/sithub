<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['accountno', 'bankid', 'beneficiaryname', 'codeType', 'ifsccode', 'language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];

$accountNumber = preg_replace('/\\s+/', '', trim((string)$body['accountno']));
$bankId = (int)$body['bankid'];
$beneficiary = trim((string)$body['beneficiaryname']);
$ifsc = strtoupper(trim((string)$body['ifsccode']));
$codeType = (int)$body['codeType'];
$email = trim((string)($body['email'] ?? ''));
$mobile = preg_replace('/[^0-9+]/', '', trim((string)($body['mobileno'] ?? '')));
$catalog = app_api_bank_catalog();

if (!isset($catalog[$bankId]) || !preg_match('/^[0-9A-Za-z]{6,34}$/', $accountNumber) || !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc) || app_api_text_length($beneficiary) < 2 || app_api_text_length($beneficiary) > 100 || preg_match('/[\\x00-\\x1F\\x7F]/', $beneficiary)) {
    app_api_send(null, 7, 'Enter valid bank account details', 200, 6);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    app_api_send(null, 7, 'Enter a valid email address', 200, 6);
}
if (!app_table_exists('khate')) {
    app_api_send(null, 8, 'Bank account service is unavailable', 503, 8);
}

try {
    $duplicate = $conn->prepare('SELECT shonu FROM khate WHERE byabaharkarta=? AND khatesankhye=? LIMIT 1');
    if ($duplicate) {
        $duplicate->bind_param('is', $userId, $accountNumber);
        $duplicate->execute();
        $duplicate->store_result();
        $exists = $duplicate->num_rows > 0;
        $duplicate->close();
        if ($exists) {
            app_api_send(null, 1, 'This bank account is already linked', 200, 6);
        }
    }
    $bankName = $catalog[$bankId];
    $status = 1;
    $stmt = $conn->prepare('INSERT INTO khate (byabaharkarta,khatesankhye,khatakrama,phalanubhavi,kodprakara,daka,kod,khatehesaru,duravani,sthiti) VALUES (?,?,?,?,?,?,?,?,?,?)');
    if (!$stmt) {
        throw new RuntimeException('Bank account could not be saved.');
    }
    $stmt->bind_param('isisissssi', $userId, $accountNumber, $bankId, $beneficiary, $codeType, $email, $ifsc, $bankName, $mobile, $status);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Bank account could not be saved.');
    }
    $id = (int)$stmt->insert_id;
    $stmt->close();
    app_audit('user#' . $userId, 'bank_account_linked', 'bank_account', (string)$id, ['bank' => $bankName]);
    app_api_send(['bid' => $id, 'bankName' => $bankName]);
} catch (Throwable $error) {
    error_log('[SetWithdrawalBankCard] ' . $error->getMessage());
    app_api_send(null, 8, 'Bank account could not be saved', 500, 8);
}
