<?php
@ob_start();
header('Content-Type: application/json; charset=utf-8');

include __DIR__ . "/../serive/samparka.php";
$config = include __DIR__ . '/watchpay_config.php';

function logit($m){
    global $config;
    file_put_contents($config['LOG_FILE'],date('c')." | ".$m.PHP_EOL,FILE_APPEND);
}

function normalize_amount($a){
    return number_format((float)$a,2,'.','');
}

$amount = normalize_amount($_GET['amount']);
$uid    = (int)$_GET['uid'];

if($amount<=0){
    echo json_encode(['status'=>false,'message'=>'invalid amount']);
    exit;
}

/* get user mobile */
$stmt=$conn->prepare("SELECT mobile FROM shonu_subjects WHERE id=? LIMIT 1");
$stmt->bind_param('i',$uid);
$stmt->execute();
$stmt->bind_result($mobile);
$stmt->fetch();
$stmt->close();

if(!$mobile){
    echo json_encode(['status'=>false,'message'=>'user not found']);
    exit;
}

/* create order */
$merchant_order_no = 'ORD_'.time().rand(1000,9999);

/* SIGNATURE */
$params = [
    "amount"=>$amount,
    "callback_url"=>$config['NOTIFY_URL'],
    "merchant_id"=>$config['WATCH_MERCHANT_ID'],
    "merchant_order_no"=>$merchant_order_no
];

ksort($params);

$signStr="";
foreach($params as $k=>$v){
    $signStr.=$k."=".$v."&";
}
$signStr.="key=".$config['WATCH_API_KEY'];

$signature = md5($signStr);

/* payload */
$payload=[
    "merchant_id"=>$config['WATCH_MERCHANT_ID'],
    "api_key"=>$config['WATCH_API_KEY'],
    "amount"=>$amount,
    "merchant_order_no"=>$merchant_order_no,
    "callback_url"=>$config['NOTIFY_URL'],
    "extra"=>$uid,
    "signature"=>$signature
];

$ch=curl_init();
curl_setopt($ch,CURLOPT_URL,$config['WATCH_BASE_URL'].$config['WATCH_CREATE_PATH']);
curl_setopt($ch,CURLOPT_POST,1);
curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));
curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
curl_setopt($ch,CURLOPT_HTTPHEADER,['Content-Type: application/json']);
$response=curl_exec($ch);
curl_close($ch);

$res=json_decode($response,true);
logit("CREATE: ".$response);

if(!empty($res['success']) && !empty($res['payment_url'])){

    /* insert pending */
    $createdate=date("Y-m-d H:i:s");
    $payid=2;
    $balakedara=(string)$uid;
    $mottaFloat=(float)$amount;
    $srl=$merchant_order_no;
    $refNum=$res['order_no'];
    $upi='WatchPay';
    $sthiti=0;

    $sql="INSERT INTO thevani 
    (payid,balakedara,motta,dharavahi,mula,ullekha,duravani,ekikrtapavati,dinankavannuracisi,madari,pavatiaidi,sthiti)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";

    $stmt=$conn->prepare($sql);
    $ekik='1005';
    $pav=2;

    $stmt->bind_param(
        "isdsssssssii",
        $payid,
        $balakedara,
        $mottaFloat,
        $srl,
        $upi,
        $refNum,
        $mobile,
        $upi,
        $createdate,
        $ekik,
        $pav,
        $sthiti
    );
    $stmt->execute();
    $stmt->close();

    header("Location: ".$res['payment_url']);
    exit;
}

echo json_encode(['status'=>false,'message'=>'gateway error','res'=>$res]);
