<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['date', 'language', 'pageNo', 'pageSize', 'random', 'signature', 'timestamp', 'type'] as $field) {
    if (!array_key_exists($field, $body) || $body[$field] === null) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();
$userId = (int)$user['id'];

$pageText = is_scalar($body['pageNo']) ? trim((string)$body['pageNo']) : '';
$sizeText = is_scalar($body['pageSize']) ? trim((string)$body['pageSize']) : '';
$typeText = is_scalar($body['type']) ? trim((string)$body['type']) : '';
$date = is_scalar($body['date']) ? trim((string)$body['date']) : '';
if (preg_match('/^[1-9]\d{0,5}$/', $pageText) !== 1 || preg_match('/^[1-9]\d{0,2}$/', $sizeText) !== 1 || preg_match('/^-?\d{1,3}$/', $typeText) !== 1) {
    app_api_send(null, 7, 'Param is Invalid', 200, 6);
}
$pageNo = (int)$pageText;
$pageSize = (int)$sizeText;
$type = (int)$typeText;
if ($pageSize < 1 || $pageSize > 50 || $type < -1 || $type > 200) {
    app_api_send(null, 7, 'Param is Invalid', 200, 6);
}
if ($date !== '') {
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dateParts) !== 1 || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1])) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}

/** Only fixed column names are passed by this endpoint. */
function app_transaction_date_filter(string $column, string $date): string
{
    if ($date === '') return '';
    if (preg_match('/^[A-Za-z0-9_.`]+$/', $column) !== 1) throw new RuntimeException('Invalid transaction date column');
    return " AND DATE($column)='" . $date . "'";
}

function app_transaction_wants(int $requested, int ...$types): bool
{
    return $requested === -1 || in_array($requested, $types, true);
}

$sources = [];
$uid = $userId; // Authenticated integer; never accepted from request data.
$betTables = [
    'bajikattuttate', 'bajikattuttate_drei', 'bajikattuttate_funf', 'bajikattuttate_zehn',
    'bajikattuttate_aidudi', 'bajikattuttate_aidudi_drei', 'bajikattuttate_aidudi_funf', 'bajikattuttate_aidudi_zehn',
    'bajikattuttate_kemuru', 'bajikattuttate_kemuru_drei', 'bajikattuttate_kemuru_funf', 'bajikattuttate_kemuru_zehn',
    'bajikattuttate_trx', 'bajikattuttate_trx3', 'bajikattuttate_trx5', 'bajikattuttate_trx10',
];
foreach ($betTables as $table) {
    if (!app_table_exists($table) || !app_transaction_wants($type, 0, 2)) continue;
    $dateSql = app_transaction_date_filter('tiarikala', $date);
    if ($type === -1) {
        $sources[] = "SELECT CAST(parichaya AS CHAR) orderNum, CASE WHEN phalaphala='gagner' THEN CAST(sesabida AS DECIMAL(18,4)) ELSE CAST(ketebida AS DECIMAL(18,4)) END amount, CASE WHEN phalaphala='gagner' THEN 2 ELSE 0 END txnType, CASE WHEN phalaphala='gagner' THEN 'Jackpot increase' ELSE 'Bet amount reduced' END typeName, CASE WHEN phalaphala='gagner' THEN '8002' ELSE '8000' END typeNameCode, tiarikala addTime, '' remark FROM `$table` WHERE byabaharkarta=$uid$dateSql";
    } elseif ($type === 2) {
        $sources[] = "SELECT CAST(parichaya AS CHAR) orderNum, CAST(sesabida AS DECIMAL(18,4)) amount, 2 txnType, 'Jackpot increase' typeName, '8002' typeNameCode, tiarikala addTime, '' remark FROM `$table` WHERE byabaharkarta=$uid AND phalaphala='gagner'$dateSql";
    } else {
        $sources[] = "SELECT CAST(parichaya AS CHAR) orderNum, CAST(ketebida AS DECIMAL(18,4)) amount, 0 txnType, 'Bet amount reduced' typeName, '8000' typeNameCode, tiarikala addTime, '' remark FROM `$table` WHERE byabaharkarta=$uid$dateSql";
    }
}

if (app_transaction_wants($type, 1) && app_table_exists('dailysalary')) {
    $sources[] = "SELECT CAST(macau AS CHAR), CAST(salary AS DECIMAL(18,4)), 1, 'Salary', '8001', createdate, '' FROM dailysalary WHERE userid=$uid" . app_transaction_date_filter('createdate', $date);
}
if (app_transaction_wants($type, 1) && app_table_exists('commission')) {
    $sources[] = "SELECT CAST(id AS CHAR), CAST(rebateAmount_Last AS DECIMAL(18,4)), 1, 'Agency commission', '8001', created_timestamp, '' FROM commission WHERE user_id=$uid" . app_transaction_date_filter('created_timestamp', $date);
}
if (app_transaction_wants($type, 4) && app_table_exists('thevani')) {
    $sources[] = "SELECT CAST(shonu AS CHAR), CAST(motta AS DECIMAL(18,4)), 4, 'Deposit', '8004', dinankavannuracisi, '' FROM thevani WHERE balakedara=$uid AND sthiti=1" . app_transaction_date_filter('dinankavannuracisi', $date);
}
if (app_transaction_wants($type, 4, 11) && app_table_exists('app_deposit_requests')) {
    $manualType = $type === 4 ? 4 : 11;
    $manualCode = $manualType === 4 ? '8004' : '8011';
    $sources[] = "SELECT CONCAT('MD-',id), CAST(amount AS DECIMAL(18,4)), $manualType, 'Manual recharge', '$manualCode', COALESCE(credited_at,updated_at,created_at), COALESCE(admin_note,'') FROM app_deposit_requests WHERE user_id=$uid AND status='approved'" . app_transaction_date_filter('credited_at', $date);
}
if (app_transaction_wants($type, 5) && app_table_exists('hintegedukolli')) {
    $sources[] = "SELECT CAST(shonu AS CHAR), CAST(motta AS DECIMAL(18,4)), 5, 'Withdraw', '8005', dinankavannuracisi, COALESCE(remarks,'') FROM hintegedukolli WHERE balakedara=$uid" . app_transaction_date_filter('dinankavannuracisi', $date);
}
if (app_transaction_wants($type, 7) && app_table_exists('cihne')) {
    $sources[] = "SELECT CAST(dearlord AS CHAR), CAST(todayblessings AS DECIMAL(18,4)), 7, 'Daily check-in', '8007', amen, '' FROM cihne WHERE identity=$uid" . app_transaction_date_filter('amen', $date);
}
if (app_transaction_wants($type, 12) && app_table_exists('shonu_kaichila')) {
    $sources[] = "SELECT CAST(kramasankhye AS CHAR), CAST(bonus AS DECIMAL(18,4)), 12, 'Sign up reward', '8012', dinankavannuracisi, '' FROM shonu_kaichila WHERE balakedara=$uid AND bonus<>0" . app_transaction_date_filter('dinankavannuracisi', $date);
}
if (app_transaction_wants($type, 14) && app_table_exists('egrahcer_sonub')) {
    $sources[] = "SELECT CAST(id AS CHAR), CAST(CASE sturgis WHEN 1 THEN 60 WHEN 2 THEN 20 WHEN 3 THEN 150 WHEN 4 THEN 300 WHEN 5 THEN 600 WHEN 6 THEN 2000 WHEN 7 THEN 5000 WHEN 8 THEN 10000 ELSE 0 END AS DECIMAL(18,4)), 14, 'First deposit bonus', '8014', time, '' FROM egrahcer_sonub WHERE dr=$uid AND status=1" . app_transaction_date_filter('time', $date);
}
if (app_transaction_wants($type, 20) && app_table_exists('noitativni_sonub')) {
    $sources[] = "SELECT CAST(id AS CHAR), CAST(motta AS DECIMAL(18,4)), 20, 'Invite bonus', '8020', time, '' FROM noitativni_sonub WHERE arthur=$uid AND status=1" . app_transaction_date_filter('time', $date);
}
if (app_transaction_wants($type, 3) && app_table_exists('hodike_balakedara')) {
    $sources[] = "SELECT CAST(kani AS CHAR), CAST(price AS DECIMAL(18,4)), 3, 'Red Envelope', '8003', shonu, COALESCE(remark,'') FROM hodike_balakedara WHERE userkani=$uid" . app_transaction_date_filter('shonu', $date);
}
if (app_transaction_wants($type, 102) && app_table_exists('rebetrec')) {
    $sources[] = "SELECT CAST(id AS CHAR), CAST(motta AS DECIMAL(18,4)), 102, 'Betting rebate', '8102', created_at, '' FROM rebetrec WHERE user_id=$uid" . app_transaction_date_filter('created_at', $date);
}
if (app_transaction_wants($type, 119) && app_table_exists('spinrec')) {
    $sources[] = "SELECT CAST(id AS CHAR), CAST(prize AS DECIMAL(18,4)), 119, 'Turntable award', '8119', time, '' FROM spinrec WHERE user_id=$uid" . app_transaction_date_filter('time', $date);
}
if (app_transaction_wants($type, 119) && app_table_exists('app_turntable_draws')) {
    $sources[] = "SELECT CONCAT('TT-',id), CAST(prize_amount AS DECIMAL(18,4)), 119, 'Turntable award', '8119', created_at, COALESCE(prize_label,'') FROM app_turntable_draws WHERE user_id=$uid" . app_transaction_date_filter('created_at', $date);
}
if (app_transaction_wants($type, 29, 30) && app_table_exists('viprec')) {
    $vipCondition = $type === 29 ? ' AND type=1' : ($type === 30 ? ' AND type=2' : '');
    $sources[] = "SELECT CAST(id AS CHAR), CAST(motta AS DECIMAL(18,4)), CASE WHEN type=2 THEN 30 ELSE 29 END, 'VIP', CASE WHEN type=2 THEN '8030' ELSE '8029' END, created_at, 'VIP' FROM viprec WHERE user_id=$uid$vipCondition" . app_transaction_date_filter('created_at', $date);
}
if (app_table_exists('saas_wallet_ledger')) {
    if (app_transaction_wants($type, 0)) {
        $sources[] = "SELECT entry_key, ABS(CAST(amount AS DECIMAL(18,4))), 0, 'Bet amount reduced', '8000', created_at, '' FROM saas_wallet_ledger WHERE user_id=$uid AND entry_type='bet_stake'" . app_transaction_date_filter('created_at', $date);
    }
    if (app_transaction_wants($type, 2)) {
        $sources[] = "SELECT entry_key, CAST(amount AS DECIMAL(18,4)), 2, 'Jackpot increase', '8002', created_at, '' FROM saas_wallet_ledger WHERE user_id=$uid AND entry_type='bet_payout'" . app_transaction_date_filter('created_at', $date);
    }
    if (app_transaction_wants($type, 10)) {
        $sources[] = "SELECT entry_key, CAST(amount AS DECIMAL(18,4)), 10, 'Recharge gift', '8010', created_at, '' FROM saas_wallet_ledger WHERE user_id=$uid AND entry_type='channel_bonus'" . app_transaction_date_filter('created_at', $date);
    }
    if (app_transaction_wants($type, 130)) {
        $sources[] = "SELECT entry_key, CAST(amount AS DECIMAL(18,4)), 130, 'Invitation wheel reward', '8130', created_at, '' FROM saas_wallet_ledger WHERE user_id=$uid AND entry_type='spin_transfer'" . app_transaction_date_filter('created_at', $date);
    }
}
if (app_table_exists('app_provider_transactions') && app_transaction_wants($type, 21, 22)) {
    $operationFilter = $type === 21 ? " AND operation IN ('cancel_bet','cancel_session','session_2')" : ($type === 22 ? " AND operation IN ('bet','session_1')" : '');
    $sources[] = "SELECT provider_tx_id, CAST(amount AS DECIMAL(18,4)), CASE WHEN operation IN ('bet','session_1') THEN 22 ELSE 21 END, CASE WHEN operation IN ('bet','session_1') THEN 'Game transfer out' ELSE 'Game transfer in' END, CASE WHEN operation IN ('bet','session_1') THEN '8022' ELSE '8021' END, created_at, operation FROM app_provider_transactions WHERE user_id=$uid AND status='completed'$operationFilter" . app_transaction_date_filter('created_at', $date);
}

$data = ['list'=>[], 'pageNo'=>$pageNo, 'totalPage'=>0, 'totalCount'=>0];
if ($sources) {
    $union = implode(' UNION ALL ', $sources);
    try {
        $countResult = $conn->query("SELECT COUNT(*) total FROM ($union) transaction_rows");
        $countRow = $countResult ? $countResult->fetch_assoc() : null;
        $total = (int)($countRow['total'] ?? 0);
        $offset = ($pageNo - 1) * $pageSize;
        $result = $conn->query("SELECT orderNum,amount,txnType,typeName,typeNameCode,addTime,remark FROM ($union) transaction_rows ORDER BY addTime DESC,orderNum DESC LIMIT $pageSize OFFSET $offset");
        while ($result && ($row = $result->fetch_assoc())) {
            $data['list'][] = [
                'amount'=>(float)$row['amount'],
                'type'=>(int)$row['txnType'],
                'typeName'=>(string)$row['typeName'],
                'typeNameCode'=>(string)$row['typeNameCode'],
                'orderNum'=>(string)$row['orderNum'],
                'addTime'=>(string)$row['addTime'],
                'remark'=>(string)($row['remark'] ?? ''),
            ];
        }
        $data['totalCount'] = $total;
        $data['totalPage'] = $total > 0 ? (int)ceil($total / $pageSize) : 0;
    } catch (Throwable $error) {
        error_log('[transactions] ' . $error->getMessage());
        app_api_send(null, 8, 'Transaction history is temporarily unavailable', 503, 8);
    }
}

app_api_send($data);
