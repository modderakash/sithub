<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$input  = app_api_input();
app_api_require_signature($input);
$user   = app_api_user();
$userId = (int)$user['id'];

// ── Validate required fields ─────────────────────────────────────────────────
$beneficiaryName = trim((string)($input['beneficiaryName'] ?? ''));
$accountNo       = trim((string)($input['accountNo']       ?? ''));
$mobileNo        = trim((string)($input['mobileNo']        ?? ''));

if ($beneficiaryName === '' || $accountNo === '' || $mobileNo === '') {
    app_api_send(null, 7, 'Param Invalid', 200, 6);
}

// Basic UPI-ID format check (name@bank)
if (!preg_match('/^[a-zA-Z0-9._\-]{2,}@[a-zA-Z0-9._\-]{2,}$/', $accountNo)) {
    app_api_send(null, 7, 'Invalid UPI ID format', 200, 6);
}

// ── Primary table: upi_address (read by getWithdrawals.php withdrawid=2) ─────
//
//  Columns expected by getWithdrawals.php:
//    byabaharkarta  → user id
//    khatesankhye   → UPI account / ID
//    khatakrama     → category (must be 2 for UPI)
//    phalanubhavi   → beneficiary name
//    duravani       → mobile number
//
if (app_table_exists('upi_address')) {
    // Ensure all needed columns are present before writing
    $missingCol = false;
    foreach (['byabaharkarta', 'khatesankhye', 'khatakrama', 'phalanubhavi', 'duravani'] as $col) {
        if (!app_column_exists('upi_address', $col)) {
            $missingCol = true;
            break;
        }
    }

    if (!$missingCol) {
        // One UPI per user: upsert on (byabaharkarta, khatakrama)
        $stmt = $conn->prepare(
            'INSERT INTO upi_address (byabaharkarta, khatesankhye, khatakrama, phalanubhavi, duravani)
             VALUES (?, ?, 2, ?, ?)
             ON DUPLICATE KEY UPDATE
               khatesankhye  = VALUES(khatesankhye),
               phalanubhavi  = VALUES(phalanubhavi),
               duravani      = VALUES(duravani)'
        );
        if ($stmt) {
            $stmt->bind_param('isss', $userId, $accountNo, $beneficiaryName, $mobileNo);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        // Columns are missing – try a plain INSERT; existing rows stay untouched
        $safeAccount = $conn->real_escape_string($accountNo);
        $safeName    = $conn->real_escape_string($beneficiaryName);
        $safeMobile  = $conn->real_escape_string($mobileNo);
        $conn->query(
            "INSERT INTO upi_address (byabaharkarta, khatesankhye, khatakrama, phalanubhavi, duravani)
             VALUES ({$userId}, '{$safeAccount}', 2, '{$safeName}', '{$safeMobile}')"
        );
    }
}

// ── Legacy / fallback table: upi_withdrawal ──────────────────────────────────
//  Several other endpoints (GetNewUPIBindMobileNo, etc.) still read this table.
//  Keep it in sync so nothing breaks.
if (app_table_exists('upi_withdrawal')) {
    $safeAccount = $conn->real_escape_string($accountNo);
    $safeName    = $conn->real_escape_string($beneficiaryName);
    $safeMobile  = $conn->real_escape_string($mobileNo);

    $conn->query(
        "INSERT INTO upi_withdrawal (user_id, upi_id, mobile, name)
         VALUES ('{$userId}', '{$safeAccount}', '{$safeMobile}', '{$safeName}')
         ON DUPLICATE KEY UPDATE
           upi_id = '{$safeAccount}',
           mobile = '{$safeMobile}',
           name   = '{$safeName}'"
    );
}

app_api_send(null, 0, 'Succeed', 200, 0);
