<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$user = app_api_user();

if (!app_setting_bool('manual_deposit_enabled', true) || !app_setting_bool('deposit_enabled', true)) {
    app_api_send(null, 12, 'Deposits are currently disabled', 200);
}
if (!app_table_exists('app_payment_methods') || !app_table_exists('app_deposit_requests')) {
    app_api_send(null, 8, 'Deposit service is being prepared. Please try again shortly.', 503, 8);
}

$input = app_api_input();
$code = preg_replace('/[^a-z0-9_-]/i', '', (string)($input['method_code'] ?? ''));
$amountRaw = trim((string)($input['amount'] ?? ''));
$reference = trim((string)($input['reference_no'] ?? ''));
if ($code === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $amountRaw)) {
    app_api_send(null, 7, 'Enter a valid payment method and amount', 200);
}
$amount = round((float)$amountRaw, 2);
if ($reference === '' || app_api_text_length($reference) > 120 || !preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._\/-]{2,119}$/u', $reference)) {
    app_api_send(null, 7, 'Enter a valid UTR or reference number', 200);
}

$method = null;
$stmt = $conn->prepare('SELECT min_amount,max_amount FROM app_payment_methods WHERE code=? AND enabled=1 LIMIT 1');
if ($stmt) {
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $stmt->bind_result($minAmount, $maxAmount);
    if ($stmt->fetch()) {
        $method = ['min_amount' => (float)$minAmount, 'max_amount' => (float)$maxAmount];
    }
    $stmt->close();
}
if (!$method) {
    app_api_send(null, 7, 'Payment method is unavailable', 200);
}
if ($amount < $method['min_amount'] || $amount > $method['max_amount']) {
    app_api_send(null, 7, 'Amount is outside the allowed range', 200);
}

// Reject an existing reference before storing a file. The database unique key
// remains the final concurrency guard.
$stmt = $conn->prepare('SELECT id FROM app_deposit_requests WHERE reference_no=? LIMIT 1');
if (!$stmt) {
    app_api_send(null, 8, 'Deposit service is temporarily unavailable', 503, 8);
}
$stmt->bind_param('s', $reference);
$stmt->execute();
$stmt->store_result();
$duplicate = $stmt->num_rows > 0;
$stmt->close();
if ($duplicate) {
    app_api_send(null, 7, 'This reference number was already submitted', 200);
}

$uid = (int)$user['id'];
$stmt = $conn->prepare("SELECT COUNT(*) FROM app_deposit_requests WHERE user_id=? AND status='pending' AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)");
if ($stmt) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->bind_result($recentCount);
    $stmt->fetch();
    $stmt->close();
    if ((int)$recentCount >= 3) {
        app_api_send(null, 10, 'Too many requests. Please wait a minute and try again.', 429, 10);
    }
}

$receiptPath = null;
$absoluteReceiptPath = null;
if (isset($_FILES['receipt']) && (int)($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['receipt'];
    $maxBytes = 5 * 1024 * 1024;
    if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)($file['size'] ?? 0) < 1 || (int)$file['size'] > $maxBytes) {
        app_api_send(null, 7, 'Receipt upload failed or exceeds 5 MB', 200);
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        app_api_send(null, 7, 'Invalid receipt upload', 200);
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmp);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type($tmp);
    }
    $size = @getimagesize($tmp);
    if ($mime !== 'image/png' || !is_array($size) || ($size[2] ?? 0) !== IMAGETYPE_PNG || (int)$size[0] > 8000 || (int)$size[1] > 8000) {
        app_api_send(null, 7, 'Only a valid PNG receipt is allowed', 200);
    }
    try {
        $name = bin2hex(random_bytes(16)) . '.png';
    } catch (Throwable $e) {
        app_api_send(null, 8, 'Unable to prepare secure receipt storage', 500, 8);
    }
    $dir = dirname(__DIR__, 3) . '/uploads/deposit_receipts';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        app_api_send(null, 8, 'Unable to prepare receipt storage', 500, 8);
    }
    $absoluteReceiptPath = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $absoluteReceiptPath)) {
        app_api_send(null, 8, 'Unable to save receipt', 500, 8);
    }
    @chmod($absoluteReceiptPath, 0644);
    $receiptPath = '/uploads/deposit_receipts/' . $name;
} elseif (app_setting_bool('deposit_receipt_required', true)) {
    app_api_send(null, 7, 'PNG receipt is required', 200);
}

$stmt = $conn->prepare("INSERT INTO app_deposit_requests(user_id,method_code,amount,reference_no,receipt_path,status,created_at,updated_at) VALUES (?,?,?,?,?,'pending',NOW(),NOW())");
if (!$stmt) {
    if ($absoluteReceiptPath && is_file($absoluteReceiptPath)) {
        @unlink($absoluteReceiptPath);
    }
    app_api_send(null, 8, 'Unable to create deposit request', 503, 8);
}
$stmt->bind_param('isdss', $uid, $code, $amount, $reference, $receiptPath);
$saved = $stmt->execute();
$error = $stmt->errno;
$id = (int)$stmt->insert_id;
$stmt->close();
if (!$saved) {
    if ($absoluteReceiptPath && is_file($absoluteReceiptPath)) {
        @unlink($absoluteReceiptPath);
    }
    if ($error === 1062) {
        app_api_send(null, 7, 'This reference number was already submitted', 200);
    }
    app_api_send(null, 8, 'Unable to create deposit request', 503, 8);
}

app_audit('user:' . $uid, 'manual_deposit.create', 'deposit_request', (string)$id, [
    'method' => $code,
    'amount' => $amount,
    'reference' => $reference,
]);
app_api_send(['requestId' => $id, 'status' => 'pending']);
