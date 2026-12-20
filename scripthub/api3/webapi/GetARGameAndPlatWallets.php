<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user = app_api_user();

$stmt = $conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? LIMIT 1');
$uid = (int)$user['id'];
$stmt->bind_param('i', $uid);
$stmt->execute();
$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$stmt->close();

$balance = $row ? (float)$row['motta'] : 0.0;
app_api_send([
    'amount' => $balance,
    'thidGameBalanceList' => [
        ['vendorCode' => 'Lottery', 'balance' => $balance],
    ],
]);
