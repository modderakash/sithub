<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$user = app_api_user();
if (!app_table_exists('thevani')) {
    app_api_send(['list' => [], 'pageNo' => 1, 'totalPage' => 0, 'totalCount' => 0]);
}

$userId = (int)$user['id'];
$page = max(1, (int)($body['pageNo'] ?? 1));
$size = max(1, min(100, (int)($body['pageSize'] ?? 10)));
$offset = ($page - 1) * $size;
$state = (int)($body['state'] ?? -1);
if (!in_array($state, [-1, 0, 1, 2], true)) {
    $state = -1;
}
$payId = max(0, (int)($body['payId'] ?? 0));
$payType = max(0, (int)($body['payTypeId'] ?? 0));
$start = trim((string)($body['startDate'] ?? ''));
$end = trim((string)($body['endDate'] ?? ''));
$start = preg_match('/^\d{4}-\d{2}-\d{2}/', $start) ? substr($start, 0, 10) . ' 00:00:00' : '';
$end = preg_match('/^\d{4}-\d{2}-\d{2}/', $end) ? substr($end, 0, 10) . ' 23:59:59' : '';

try {
    $where = "balakedara=? AND (?=-1 OR sthiti=?) AND (?=0 OR pavatiaidi=?) AND (?=0 OR madari=?) AND (?='' OR dinankavannuracisi>=?) AND (?='' OR dinankavannuracisi<=?)";
    $stmt = $conn->prepare('SELECT COUNT(*) FROM thevani WHERE ' . $where);
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare recharge count.');
    }
    $stmt->bind_param('iiiiiiissss', $userId, $state, $state, $payId, $payId, $payType, $payType, $start, $start, $end, $end);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    $total = (int)$total;

    $stmt = $conn->prepare('SELECT dharavahi,dinankavannuracisi,madari,motta,sthiti,pavatiaidi,mula FROM thevani WHERE ' . $where . ' ORDER BY shonu DESC LIMIT ? OFFSET ?');
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare recharge history.');
    }
    $stmt->bind_param('iiiiiiissssii', $userId, $state, $state, $payId, $payId, $payType, $payType, $start, $start, $end, $end, $size, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    $list = [];
    while ($result && ($row = $result->fetch_assoc())) {
        $list[] = [
            'rechargeNumber' => (string)$row['dharavahi'],
            'addTime' => (string)$row['dinankavannuracisi'],
            'type' => (int)$row['madari'],
            'price' => (float)$row['motta'],
            'state' => (int)$row['sthiti'],
            'uRate' => null,
            'uGold' => 0,
            'payID' => (int)$row['pavatiaidi'],
            'payName' => (string)$row['mula'],
        ];
    }
    $stmt->close();
    app_api_send([
        'list' => $list,
        'pageNo' => $page,
        'totalPage' => $total > 0 ? (int)ceil($total / $size) : 0,
        'totalCount' => $total,
    ]);
} catch (Throwable $error) {
    error_log('[GetRechargeRecord] ' . $error->getMessage());
    app_api_send(null, 8, 'Unable to load recharge history', 503, 8);
}
