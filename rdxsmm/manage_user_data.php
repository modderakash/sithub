<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 0;

function dt_response(int $draw, int $total, int $filtered, array $data, ?string $error = null): void
{
    $payload = [
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $data,
    ];
    if ($error !== null && $error !== '') {
        $payload['message'] = $error;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['unohs'])) {
    http_response_code(401);
    dt_response($draw, 0, 0, [], 'Admin session expired. Please sign in again.');
}

require __DIR__ . '/conn.php';

function dt_table_exists(mysqli $db, string $table): bool
{
    $safe = $db->real_escape_string($table);
    $sql = "SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='{$safe}' LIMIT 1";
    $result = $db->query($sql);
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function dt_column_exists(mysqli $db, string $table, string $column): bool
{
    $safeTable = $db->real_escape_string($table);
    $safeColumn = $db->real_escape_string($column);
    $sql = "SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='{$safeTable}' AND column_name='{$safeColumn}' LIMIT 1";
    $result = $db->query($sql);
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function dt_scalar(mysqli $db, string $sql): int
{
    $result = $db->query($sql);
    if (!$result) return 0;
    $row = $result->fetch_row();
    return (int)($row[0] ?? 0);
}

function dt_js_string(string $value): string
{
    return htmlspecialchars((string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
}

try {
    if (!dt_table_exists($conn, 'shonu_subjects')) {
        dt_response($draw, 0, 0, [], 'Required user table is not available.');
    }

    $start = max(0, (int)($_GET['start'] ?? 0));
    $length = (int)($_GET['length'] ?? 50);
    if ($length < 1) $length = 50;
    $length = min($length, 200);

    $globalSearch = trim((string)($_GET['search']['value'] ?? ''));
    $mobileSearch = trim((string)($_GET['columns'][0]['search']['value'] ?? ''));
    $idSearch = trim((string)($_GET['columns'][3]['search']['value'] ?? ''));

    $whereParts = [];
    if ($globalSearch !== '') {
        $q = $conn->real_escape_string($globalSearch);
        $whereParts[] = "(s.mobile LIKE '%{$q}%' OR s.owncode LIKE '%{$q}%' OR s.code LIKE '%{$q}%' OR CAST(s.id AS CHAR) LIKE '%{$q}%')";
    }
    if ($mobileSearch !== '') {
        $q = $conn->real_escape_string($mobileSearch);
        $whereParts[] = "s.mobile LIKE '%{$q}%'";
    }
    if ($idSearch !== '') {
        $q = $conn->real_escape_string($idSearch);
        $whereParts[] = "CAST(s.id AS CHAR) LIKE '%{$q}%'";
    }
    $whereSql = $whereParts ? ' WHERE ' . implode(' AND ', $whereParts) : '';

    $hasWallet = dt_table_exists($conn, 'shonu_kaichila')
        && dt_column_exists($conn, 'shonu_kaichila', 'balakedara')
        && dt_column_exists($conn, 'shonu_kaichila', 'motta');

    $hasDeposit = dt_table_exists($conn, 'thevani')
        && dt_column_exists($conn, 'thevani', 'balakedara')
        && dt_column_exists($conn, 'thevani', 'motta');
    $depositStatusColumn = '';
    if ($hasDeposit) {
        if (dt_column_exists($conn, 'thevani', 'sthiti')) $depositStatusColumn = 'sthiti';
        elseif (dt_column_exists($conn, 'thevani', 'status')) $depositStatusColumn = 'status';
    }
    $depositCondition = $depositStatusColumn !== '' ? " AND d.`{$depositStatusColumn}`='1'" : '';

    $hasBank = dt_table_exists($conn, 'khate')
        && dt_column_exists($conn, 'khate', 'byabaharkarta');
    $bankStatusColumn = $hasBank && dt_column_exists($conn, 'khate', 'sthiti') ? 'sthiti' : '';
    $bankOrderColumn = $hasBank && dt_column_exists($conn, 'khate', 'shonu') ? 'shonu' : '';
    $bankCondition = $bankStatusColumn !== '' ? " AND k.`{$bankStatusColumn}`='1'" : '';
    $bankOrder = $bankOrderColumn !== '' ? " ORDER BY k.`{$bankOrderColumn}` ASC" : '';

    $walletJoin = '';
    $walletSelect = $hasWallet ? 'COALESCE((SELECT w.motta FROM shonu_kaichila w WHERE w.balakedara=s.id LIMIT 1),0)' : '0';
    $depositTotalSelect = $hasDeposit
        ? "COALESCE((SELECT SUM(d.motta) FROM thevani d WHERE d.balakedara=s.id{$depositCondition}),0)"
        : '0';
    $firstDepositSelect = $hasDeposit
        ? "COALESCE((SELECT d.motta FROM thevani d WHERE d.balakedara=s.id{$depositCondition} ORDER BY d.motta ASC LIMIT 1),0)"
        : '0';

    $ifscSelect = ($hasBank && dt_column_exists($conn, 'khate', 'kod'))
        ? "COALESCE((SELECT k.kod FROM khate k WHERE k.byabaharkarta=s.id{$bankCondition}{$bankOrder} LIMIT 1),'')"
        : "''";
    $accountSelect = ($hasBank && dt_column_exists($conn, 'khate', 'khatesankhye'))
        ? "COALESCE((SELECT k.khatesankhye FROM khate k WHERE k.byabaharkarta=s.id{$bankCondition}{$bankOrder} LIMIT 1),'')"
        : "''";

    $total = dt_scalar($conn, 'SELECT COUNT(*) FROM shonu_subjects');
    $filtered = dt_scalar($conn, "SELECT COUNT(*) FROM shonu_subjects s{$whereSql}");

    $sql = "SELECT
                s.mobile,
                s.owncode,
                s.code,
                s.id,
                s.createdate,
                s.status,
                s.pwd,
                {$walletSelect} AS wallet_balance,
                {$depositTotalSelect} AS total_deposit,
                {$firstDepositSelect} AS first_deposit,
                {$ifscSelect} AS ifsc,
                {$accountSelect} AS account_number
            FROM shonu_subjects s
            {$walletJoin}
            {$whereSql}
            ORDER BY s.id DESC
            LIMIT {$start}, {$length}";

    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException('Unable to query user list: ' . $conn->error);
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $id = (int)($row['id'] ?? 0);
        $mobile = (string)($row['mobile'] ?? '');
        $balance = (float)($row['wallet_balance'] ?? 0);
        $status = (int)($row['status'] ?? 0);

        $editArgs = $id . ',' . dt_js_string($mobile) . ',' . json_encode($balance);
        $walletHtml = number_format($balance, 2)
            . '&nbsp;<a href="javascript:void(0)" onclick="edit(' . $editArgs . ')" class="text-aqua" title="Edit wallet"><i class="fa fa-edit"></i></a>';

        $toggle = $status === 1
            ? '<a href="javascript:void(0)" onclick="Respond(' . $id . ')" class="update-person" style="color:#0a9f6f;font-size:16px" title="Disable user"><i class="fa fa-check-square-o"></i></a>'
            : '<a href="javascript:void(0)" onclick="UnRespond(' . $id . ')" class="update-person" style="color:#ef476f;font-size:16px" title="Enable user"><i class="fa fa-square-o"></i></a>';
        $actions = '<a href="javascript:void(0)" onclick="delete_row(' . $id . ')" class="update-person" style="color:#f56954;font-size:16px" title="Delete"><i class="fa fa-trash"></i></a>&nbsp;'
            . $toggle
            . '&nbsp;<a href="user-details.php?user=' . $id . '" class="update-person" style="color:#4f46e5;font-size:16px" title="User details"><i class="fa fa-info"></i></a>';

        $created = (string)($row['createdate'] ?? '');
        $createdText = $created !== '' && strtotime($created) !== false ? date('jS M Y', strtotime($created)) : '-';

        $data[] = [
            htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)($row['owncode'] ?? ''), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)($row['code'] ?? ''), ENT_QUOTES, 'UTF-8'),
            $id,
            $walletHtml,
            number_format((float)($row['total_deposit'] ?? 0), 2),
            number_format((float)($row['first_deposit'] ?? 0), 2),
            $createdText,
            $actions,
            htmlspecialchars((string)($row['pwd'] ?? ''), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)($row['ifsc'] ?? ''), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)($row['account_number'] ?? ''), ENT_QUOTES, 'UTF-8'),
        ];
    }

    dt_response($draw, $total, $filtered, $data);
} catch (Throwable $e) {
    error_log('[admin manage_user_data] ' . $e->getMessage());
    dt_response($draw, 0, 0, [], 'The user list could not be loaded. Check the server error log for details.');
}
