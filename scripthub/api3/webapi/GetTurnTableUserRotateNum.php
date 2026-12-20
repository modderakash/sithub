<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user = app_api_user();
$uid = (int)$user['id'];

try {
    $conn->begin_transaction();
    app_spin_grant_daily($uid);
    $stmt=$conn->prepare('SELECT total_spins FROM shonu_turntable WHERE user_id=? FOR UPDATE');
    $stmt->bind_param('i',$uid);$stmt->execute();$stmt->bind_result($remaining);$found=$stmt->fetch();$stmt->close();
    if(!$found){$zero=0;$stmt=$conn->prepare('INSERT INTO shonu_turntable(user_id,invited_wheel_amount,total_spins) VALUES (?,0,?)');$stmt->bind_param('ii',$uid,$zero);$stmt->execute();$stmt->close();$remaining=0;}

    $todayDeposit=0.0;
    if(app_table_exists('thevani')){$stmt=$conn->prepare('SELECT COALESCE(SUM(motta),0) FROM thevani WHERE balakedara=? AND sthiti=1 AND dinankavannuracisi>=CURDATE()');$stmt->bind_param('i',$uid);$stmt->execute();$stmt->bind_result($todayDeposit);$stmt->fetch();$stmt->close();}
    $eligible=0;
    foreach([[100000,11],[50000,8],[10000,6],[5000,4],[2000,3],[1000,2],[500,1]] as $tier){if($todayDeposit>=$tier[0]){$eligible=$tier[1];break;}}
    $eligible=max($eligible,max(0,min(100,(int)app_setting('daily_spin_limit','1'))));
    $conn->commit();
    app_api_send(['userId'=>$uid,'date'=>date('Y-m-d H:i:s'),'sumRotateNum'=>$eligible,'surplusRotateNum'=>(int)$remaining]);
} catch(Throwable $e) {
    try{$conn->rollback();}catch(Throwable $ignored){}
    app_api_send(null,8,'Unable to load spin balance');
}
