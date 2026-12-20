<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['bid', 'withdrawid', 'signature'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];
$accountId = (int)$body['bid'];
$type = (int)$body['withdrawid'];
if ($accountId < 1 || !in_array($type, [1, 2, 3, 4, 5, 21], true)) {
    app_api_send(null, 7, 'Select a valid payment method', 200, 6);
}

try {
    if (app_table_exists('hintegedukolli')) {
        $pending = $conn->prepare('SELECT shonu FROM hintegedukolli WHERE balakedara=? AND khateshonu=? AND madari=? AND sthiti=0 LIMIT 1');
        if ($pending) {
            $pending->bind_param('iii', $userId, $accountId, $type);
            $pending->execute();
            $pending->store_result();
            $inUse = $pending->num_rows > 0;
            $pending->close();
            if ($inUse) {
                app_api_send(null, 1, 'This payment method has a pending withdrawal and cannot be deleted', 200, 6);
            }
        }
    }

    $deleted = false;
    $entity = 'withdrawal_account';
    if ($type === 1 && app_table_exists('khate')) {
        $stmt = $conn->prepare("DELETE FROM khate WHERE shonu=? AND byabaharkarta=? AND (khatehesaru IS NULL OR UPPER(khatehesaru) NOT LIKE '%TRC%') LIMIT 1");
        $entity = 'bank_account';
    } elseif ($type === 2 && app_table_exists('upi_address')) {
        $stmt = $conn->prepare('DELETE FROM upi_address WHERE id=? AND byabaharkarta=? LIMIT 1');
        $entity = 'upi_account';
    } elseif ($type === 3 && app_table_exists('khate')) {
        $stmt = $conn->prepare("DELETE FROM khate WHERE shonu=? AND byabaharkarta=? AND UPPER(khatehesaru) LIKE '%TRC%' LIMIT 1");
        $entity = 'usdt_address';
    } elseif (in_array($type, [4, 5, 21], true) && app_table_exists('bankcard')) {
        $stmt = $conn->prepare('DELETE FROM bankcard WHERE id=? AND userid=? LIMIT 1');
        $entity = 'wallet_account';
    } else {
        $stmt = null;
    }
    if ($stmt) {
        $stmt->bind_param('ii', $accountId, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows === 1;
        $stmt->close();
    }

    // Compatibility with older releases that stored USDT addresses separately.
    if (!$deleted && $type === 3 && app_table_exists('usdt_waddress')) {
        $stmt = $conn->prepare('DELETE FROM usdt_waddress WHERE id=? AND userid=? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('ii', $accountId, $userId);
            $stmt->execute();
            $deleted = $stmt->affected_rows === 1;
            $stmt->close();
        }
    }
    if (!$deleted) {
        app_api_send(null, 7, 'Payment method was not found', 200, 6);
    }
    app_audit('user#' . $userId, 'withdrawal_account_deleted', $entity, (string)$accountId, ['type' => $type]);
    app_api_send(['bid' => $accountId]);
} catch (Throwable $error) {
    error_log('[DeleteBankCard] ' . $error->getMessage());
    app_api_send(null, 8, 'Payment method could not be deleted', 500, 8);
}
