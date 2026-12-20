<?php
require_once '../../conn.php';
require_once '../../functions2.php';
require_once '../../app_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Strict-Transport-Security: max-age=31536000');
header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
header('Access-Control-Allow-Credentials: true');
$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($origin !== '') {
    $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
    $requestHost = strtolower(preg_replace('/:\\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    if ($originHost !== '' && hash_equals($requestHost, $originHost)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));

function gw_reply(array $payload, int $httpStatus = 200): void
{
    http_response_code($httpStatus);
    if (!isset($payload['serviceNowTime'])) {
        $payload['serviceNowTime'] = date('Y-m-d H:i:s');
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function gw_signature_valid(array $body): bool
{
    $provided = strtoupper(trim((string)($body['signature'] ?? '')));
    if ($provided === '') {
        return false;
    }
    unset($body['signature'], $body['timestamp'], $body['track'], $body['xosoBettingData']);
    foreach ($body as $key => $value) {
        if ($value === null || $value === '') {
            unset($body[$key]);
        }
    }
    ksort($body, SORT_STRING);
    $canonical = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return is_string($canonical) && hash_equals(strtoupper(md5($canonical)), $provided);
}

function gw_authenticated_user(mysqli $db): ?int
{
    $header = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
    $parts = preg_split('/\s+/', $header, 2);
    $token = isset($parts[1]) ? trim((string)$parts[1]) : '';
    if ($token === '' || substr_count($token, '.') !== 2) {
        return null;
    }
    try {
        $auth = json_decode((string)is_jwt_valid($token), true);
    } catch (Throwable $e) {
        error_log('[getWithdrawals token] ' . $e->getMessage());
        return null;
    }
    $userId = (int)($auth['payload']['id'] ?? 0);
    if (($auth['status'] ?? '') !== 'Success' || $userId < 1) {
        return null;
    }
    if (!app_table_exists('shonu_subjects') || !app_column_exists('shonu_subjects', 'id') || !app_column_exists('shonu_subjects', 'akshinak')) {
        return null;
    }
    try {
        $stmt = $db->prepare('SELECT status FROM shonu_subjects WHERE id=? AND akshinak=? LIMIT 1');
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('is', $userId, $token);
        $stmt->execute();
        $stmt->bind_result($status);
        $valid = $stmt->fetch() && (int)$status === 1;
        $stmt->close();
        return $valid ? $userId : null;
    } catch (Throwable $e) {
        error_log('[getWithdrawals session] ' . $e->getMessage());
        return null;
    }
}

function gw_has_columns(string $table, array $columns): bool
{
    if (!app_table_exists($table)) {
        return false;
    }
    foreach ($columns as $column) {
        if (!app_column_exists($table, $column)) {
            return false;
        }
    }
    return true;
}

function gw_rows(mysqli $db, string $sql): array
{
    $rows = [];
    try {
        $result = $db->query($sql);
        while ($result && ($row = $result->fetch_assoc())) {
            $rows[] = $row;
        }
    } catch (Throwable $e) {
        error_log('[getWithdrawals rows] ' . $e->getMessage());
    }
    return $rows;
}

function gw_scalar(mysqli $db, string $sql, float $default = 0.0): float
{
    try {
        $result = $db->query($sql);
        if (!$result) {
            return $default;
        }
        $row = $result->fetch_row();
        return isset($row[0]) && is_numeric($row[0]) ? (float)$row[0] : $default;
    } catch (Throwable $e) {
        error_log('[getWithdrawals scalar] ' . $e->getMessage());
        return $default;
    }
}

function gw_mask(string $value, int $start = 2, int $end = 2): string
{
    $value = trim($value);
    $length = strlen($value);
    if ($length <= $start + $end + 2) {
        return $value;
    }
    return substr($value, 0, $start) . str_repeat('*', max(4, $length - $start - $end)) . substr($value, -$end);
}

function gw_empty_data(): array
{
    return [
        'lastBandCarkName' => null,
        'withdrawalslist' => [],
        'withdrawalsrule' => [
            'withdrawCount' => 0,
            'withdrawRemainingCount' => 0,
            'startTime' => '00:00',
            'endTime' => '23:59',
            'fee' => 0,
            'minPrice' => 100,
            'maxPrice' => 50000,
            'amount' => 0,
            'amountofCode' => 0,
            'canWithdrawAmount' => 0,
            'c2cUnitAmount' => 0,
            'uRate' => 93,
            'uGold' => 0,
            'needBet' => 0,
        ],
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    gw_reply(['code' => 11, 'msg' => 'Method not allowed', 'msgCode' => 12], 405);
}

$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body) || !isset($body['language'], $body['random'], $body['signature'], $body['timestamp'], $body['withdrawid'])) {
    gw_reply(['code' => 7, 'msg' => 'Param is Invalid', 'msgCode' => 6]);
}
if (!gw_signature_valid($body)) {
    gw_reply(['code' => 5, 'msg' => 'Wrong signature', 'msgCode' => 3]);
}
$userId = gw_authenticated_user($conn);
if ($userId === null) {
    gw_reply(['code' => 4, 'msg' => 'No operation permission', 'msgCode' => 2], 401);
}

$withdrawId = max(1, (int)$body['withdrawid']);
$data = gw_empty_data();

try {
    if ($withdrawId === 1 && gw_has_columns('khate', ['shonu', 'byabaharkarta', 'khatehesaru', 'khatesankhye', 'kod', 'duravani', 'phalanubhavi'])) {
        $rows = gw_rows($conn, "SELECT shonu,khatehesaru,khatesankhye,kod,duravani,phalanubhavi FROM khate WHERE byabaharkarta={$userId} AND (khatehesaru IS NULL OR UPPER(khatehesaru) NOT LIKE '%TRC%') ORDER BY shonu DESC");
        foreach ($rows as $row) {
            $data['withdrawalslist'][] = [
                'bid' => (int)$row['shonu'],
                'bankName' => (string)($row['khatehesaru'] ?: 'Bank'),
                'beneficiaryName' => (string)($row['phalanubhavi'] ?? ''),
                'accountNo' => gw_mask((string)($row['khatesankhye'] ?? '')),
                'ifsCode' => (string)($row['kod'] ?? ''),
                'withType' => 1,
                'mobileNo' => gw_mask((string)($row['duravani'] ?? '')),
                'bankProvince' => '',
                'bankCity' => '',
                'bankAddress' => '',
            ];
        }
    } elseif ($withdrawId === 2) {
        // Primary source: upi_address table (canonical store after fix)
        if (gw_has_columns('upi_address', ['id', 'byabaharkarta', 'khatesankhye', 'khatakrama', 'phalanubhavi', 'duravani'])) {
            $rows = gw_rows($conn, "SELECT id,khatesankhye,phalanubhavi,duravani FROM upi_address WHERE byabaharkarta={$userId} AND khatakrama=2 ORDER BY id DESC");
            foreach ($rows as $row) {
                $data['withdrawalslist'][] = [
                    'bid'        => (int)$row['id'],
                    'upiName'    => (string)($row['phalanubhavi'] ?? ''),
                    'upiAccount' => (string)($row['khatesankhye'] ?? ''),
                    'mobileNo'   => ($row['duravani'] ?? '') !== '' ? gw_mask((string)$row['duravani']) : null,
                    'bankCode'   => 'upi',
                ];
            }
        }
        // Fallback source: upi_withdrawal table (legacy store used before the fix)
        if (!$data['withdrawalslist'] && gw_has_columns('upi_withdrawal', ['id', 'user_id', 'upi_id', 'mobile', 'name'])) {
            $rows = gw_rows($conn, "SELECT id,upi_id,name,mobile FROM upi_withdrawal WHERE user_id={$userId} ORDER BY id DESC");
            foreach ($rows as $row) {
                $data['withdrawalslist'][] = [
                    'bid'        => (int)$row['id'],
                    'upiName'    => (string)($row['name'] ?? ''),
                    'upiAccount' => (string)($row['upi_id'] ?? ''),
                    'mobileNo'   => ($row['mobile'] ?? '') !== '' ? gw_mask((string)$row['mobile']) : null,
                    'bankCode'   => 'upi',
                ];
            }
        }
    } elseif ($withdrawId === 3) {
        // The current SetWithdrawalUsdt endpoint stores TRC20 addresses in khate.
        if (gw_has_columns('khate', ['shonu', 'byabaharkarta', 'khatehesaru', 'khatesankhye', 'phalanubhavi'])) {
            $rows = gw_rows($conn, "SELECT shonu,khatehesaru,khatesankhye,phalanubhavi FROM khate WHERE byabaharkarta={$userId} AND UPPER(khatehesaru) LIKE '%TRC%' ORDER BY shonu DESC");
            foreach ($rows as $row) {
                $data['withdrawalslist'][] = [
                    'bid' => (int)$row['shonu'],
                    'bankName' => (string)($row['khatehesaru'] ?: 'TRC20'),
                    'beneficiaryName' => (string)($row['phalanubhavi'] ?? ''),
                    'usdtRemarkName' => (string)($row['phalanubhavi'] ?? ''),
                    'accountNo' => gw_mask((string)($row['khatesankhye'] ?? ''), 6, 4),
                    'ifsCode' => '',
                    'withType' => 3,
                    'mobileNo' => null,
                    'bankProvince' => '',
                    'bankCity' => '',
                    'bankAddress' => '',
                ];
            }
        }
        // Some older databases used usdt_waddress; read it only when available.
        if (!$data['withdrawalslist'] && gw_has_columns('usdt_waddress', ['id', 'userid', 'type', 'name', 'account'])) {
            $rows = gw_rows($conn, "SELECT id,type,name,account FROM usdt_waddress WHERE userid={$userId} AND type=3 ORDER BY id DESC");
            foreach ($rows as $row) {
                $data['withdrawalslist'][] = [
                    'bid' => (int)$row['id'],
                    'bankName' => 'TRC20',
                    'beneficiaryName' => (string)($row['name'] ?? ''),
                    'usdtRemarkName' => (string)($row['name'] ?? ''),
                    'accountNo' => gw_mask((string)($row['account'] ?? ''), 6, 4),
                    'ifsCode' => '',
                    'withType' => 3,
                    'mobileNo' => null,
                    'bankProvince' => '',
                    'bankCity' => '',
                    'bankAddress' => '',
                ];
            }
        }
    } elseif (in_array($withdrawId, [4, 21], true)) {
        if (gw_has_columns('bankcard', ['id', 'userid', 'type', 'name', 'account'])) {
            $rows = gw_rows($conn, "SELECT id,type,name,account FROM bankcard WHERE userid={$userId} AND type<>3 ORDER BY id DESC");
            foreach ($rows as $row) {
                $type = (int)($row['type'] ?? 0);
                $bankName = $type === 23 ? 'EasyPaisa' : ($type === 24 ? 'JazzCash' : ($withdrawId === 21 ? 'ARPay' : 'UPI'));
                $data['withdrawalslist'][] = [
                    'bid' => (int)$row['id'],
                    'bankName' => $bankName,
                    'walletName' => $bankName,
                    'beneficiaryName' => (string)($row['name'] ?? ''),
                    'accountNo' => gw_mask((string)($row['account'] ?? '')),
                    'ifsCode' => '',
                    'withType' => $type ?: $withdrawId,
                    'mobileNo' => gw_mask((string)($row['account'] ?? '')),
                    'bankProvince' => '',
                    'bankCity' => '',
                    'bankAddress' => '',
                ];
            }
        }
    }

    if ($data['withdrawalslist']) {
        $first = $data['withdrawalslist'][0];
        $data['lastBandCarkName'] = $first['beneficiaryName'] ?? $first['upiName'] ?? $first['walletName'] ?? null;
    }

    $dailyLimits = [1 => 3, 2 => 3, 3 => 5, 4 => 3, 21 => 3];
    $dailyLimit = $dailyLimits[$withdrawId] ?? 3;
    $usedToday = 0;
    if (gw_has_columns('hintegedukolli', ['balakedara', 'dinankavannuracisi'])) {
        $usedToday = (int)gw_scalar($conn, "SELECT COUNT(*) FROM hintegedukolli WHERE balakedara={$userId} AND DATE(dinankavannuracisi)=CURDATE()", 0);
    }

    $minimum = (float)app_setting('min_demo_withdraw', '100');
    $maximum = (float)app_setting('max_demo_withdraw', '50000');
    if (gw_has_columns('web_setting', ['min_withdrawal'])) {
        $minimum = gw_scalar($conn, 'SELECT COALESCE(min_withdrawal,100) FROM web_setting LIMIT 1', $minimum);
    }
    if (gw_has_columns('web_setting', ['max_withdrawal'])) {
        $maximum = gw_scalar($conn, 'SELECT COALESCE(max_withdrawal,50000) FROM web_setting LIMIT 1', $maximum);
    }
    if ($withdrawId === 3) {
        $minimum = max(10, $minimum);
        $maximum = max($minimum, $maximum);
    }

    $walletBalance = gw_has_columns('shonu_kaichila', ['balakedara', 'motta'])
        ? gw_scalar($conn, "SELECT COALESCE(motta,0) FROM shonu_kaichila WHERE balakedara={$userId} LIMIT 1", 0)
        : 0;
    $approvedDeposits = 0;
    if (gw_has_columns('thevani', ['balakedara', 'motta'])) {
        $statusClause = app_column_exists('thevani', 'sthiti') ? " AND sthiti='1'" : '';
        $approvedDeposits = gw_scalar($conn, "SELECT COALESCE(SUM(motta),0) FROM thevani WHERE balakedara={$userId}{$statusClause}", 0);
    }
    $investments = gw_has_columns('hodike_balakedara', ['userkani', 'price'])
        ? gw_scalar($conn, "SELECT COALESCE(SUM(price),0) FROM hodike_balakedara WHERE userkani={$userId}", 0)
        : 0;

    $totalBet = 0.0;
    if (gw_has_columns('saas_lottery_bets', ['user_id', 'stake'])) {
        $totalBet += gw_scalar($conn, "SELECT COALESCE(SUM(stake),0) FROM saas_lottery_bets WHERE user_id={$userId}", 0);
    }
    $legacyBetTables = [
        'bajikattuttate_trx','bajikattuttate_trx3','bajikattuttate_trx5','bajikattuttate_trx10',
        'bajikattuttate','bajikattuttate_drei','bajikattuttate_funf','bajikattuttate_zehn',
        'bajikattuttate_kemuru','bajikattuttate_kemuru_drei','bajikattuttate_kemuru_funf','bajikattuttate_kemuru_zehn',
        'bajikattuttate_aidudi','bajikattuttate_aidudi_drei','bajikattuttate_aidudi_funf','bajikattuttate_aidudi_zehn'
    ];
    foreach ($legacyBetTables as $table) {
        if (gw_has_columns($table, ['byabaharkarta', 'ketebida'])) {
            $totalBet += gw_scalar($conn, "SELECT COALESCE(SUM(ketebida),0) FROM `{$table}` WHERE byabaharkarta={$userId}", 0);
        }
    }

    $requiredTurnover = max(0, $approvedDeposits + $investments);
    $outstandingTurnover = max(0, round($requiredTurnover - $totalBet, 2));
    $canWithdraw = ($outstandingTurnover <= 0 && $approvedDeposits > 0 && app_setting_bool('withdraw_enabled', true)) ? $walletBalance : 0;

    $rules = [
        'withdrawCount' => $usedToday,
        'withdrawRemainingCount' => max(0, $dailyLimit - $usedToday),
        'startTime' => '00:00',
        'endTime' => '23:59',
        'fee' => 0,
        'minPrice' => round($minimum, 2),
        'maxPrice' => round($maximum, 2),
        'amount' => round($walletBalance, 2),
        'amountofCode' => $outstandingTurnover,
        'canWithdrawAmount' => round($canWithdraw, 2),
        'c2cUnitAmount' => 0,
        'uRate' => 93,
        'uGold' => 0,
        'needBet' => $outstandingTurnover,
    ];

    if (app_table_exists('user_withdraw_summary') && app_column_exists('user_withdraw_summary', 'user_id')) {
        $summaryRows = gw_rows($conn, "SELECT * FROM user_withdraw_summary WHERE user_id={$userId} LIMIT 1");
        $summary = $summaryRows[0] ?? null;
        if ($summary && (int)($summary['manual_override'] ?? 0) === 1) {
            $overrides = [
                'withdraw_start_time' => 'startTime',
                'withdraw_end_time' => 'endTime',
                'min_withdraw' => 'minPrice',
                'withdraw_remaining_times' => 'withdrawRemainingCount',
                'amount_of_code' => 'amountofCode',
                'can_withdraw_amount' => 'canWithdrawAmount',
                'need_to_bet' => 'needBet',
            ];
            foreach ($overrides as $column => $ruleKey) {
                if (array_key_exists($column, $summary) && $summary[$column] !== '' && $summary[$column] !== null) {
                    $rules[$ruleKey] = in_array($ruleKey, ['startTime', 'endTime'], true) ? (string)$summary[$column] : (float)$summary[$column];
                }
            }
        }
    }

    $data['withdrawalsrule'] = $rules;
    gw_reply(['data' => $data, 'code' => 0, 'msg' => 'Succeed', 'msgCode' => 0]);
} catch (Throwable $e) {
    // Optional/legacy schema differences are reported as JSON and never as an HTTP 500 page.
    error_log('[getWithdrawals fatal guard] ' . $e->getMessage());
    gw_reply(['data' => $data, 'code' => 1, 'msg' => 'Withdrawal information is temporarily unavailable', 'msgCode' => 1]);
}
