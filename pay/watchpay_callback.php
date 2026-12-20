<?php
include __DIR__ . "/../serive/samparka.php";
$config = include __DIR__ . '/watchpay_config.php';

$raw=file_get_contents("php://input");
$data=json_decode($raw,true);

file_put_contents($config['LOG_FILE'],date('c')." | CALLBACK ".$raw.PHP_EOL,FILE_APPEND);

$merchantOrder=$data['merchantOrder'] ?? '';
$orderNo=$data['orderNo'] ?? '';
$status=strtolower($data['status'] ?? '');

if(!$merchantOrder) exit;

$stmt=$conn->prepare("SELECT balakedara,motta,sthiti FROM thevani WHERE dharavahi=? LIMIT 1");
$stmt->bind_param('s',$merchantOrder);
$stmt->execute();
$stmt->bind_result($balakedara,$motta,$sthiti);
$found=$stmt->fetch();
$stmt->close();

if(!$found) exit;

/* already paid */
if($sthiti==1 && $status=='success') exit;

if($status=='success'){
    $conn->begin_transaction();

    $u=$conn->prepare("UPDATE thevani SET ullekha=?,sthiti=1 WHERE dharavahi=?");
    $u->bind_param('ss',$orderNo,$merchantOrder);
    $u->execute();
    $u->close();

    $u2=$conn->prepare("UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?");
    $u2->bind_param('ds',$motta,$balakedara);
    $u2->execute();
    $u2->close();

    $conn->commit();
}

echo json_encode(['status'=>'ok']);
