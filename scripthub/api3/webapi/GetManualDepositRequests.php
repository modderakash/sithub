<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$user = app_api_user();
if (!app_table_exists('app_deposit_requests')) {
    app_api_send(['list' => []]);
}

$uid = (int)$user['id'];
$stmt = $conn->prepare('SELECT id,method_code,amount,reference_no,receipt_path,status,admin_note,created_at,updated_at FROM app_deposit_requests WHERE user_id=? ORDER BY id DESC LIMIT 50');
if (!$stmt) {
    app_api_send(null, 8, 'Unable to load deposit history', 503, 8);
}
$stmt->bind_param('i', $uid);
$stmt->execute();
$result = $stmt->get_result();
$list = [];
while ($result && ($row = $result->fetch_assoc())) {
    $row['id'] = (int)$row['id'];
    $row['amount'] = (float)$row['amount'];
    $list[] = $row;
}
$stmt->close();
app_api_send(['list' => $list]);
