<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$input=app_api_input();app_api_require_signature($input);$user=app_api_user();$uid=(int)$user['id'];
$amountText=is_scalar($input['amount']??null)?trim((string)$input['amount']):'';
$amount=preg_match('/^(?:0|[1-9]\d{0,8})(?:\.\d{1,2})?$/',$amountText)===1?round((float)$amountText,2):0;
if($amount<=0)app_api_send(null,7,'Invalid amount');
if(!app_setting_bool('spin_enabled',true))app_api_send(null,12,'Spin transfer is temporarily disabled');

try{
    if(!app_table_exists('shonu_turntable')||!app_table_exists('shonu_kaichila')||!app_table_exists('app_spin_transfers'))throw new RuntimeException('Spin transfer service is unavailable');
    $minimum=1.0;if(app_table_exists('tbl_config')){$result=$conn->query("SELECT value FROM tbl_config WHERE name='min_withdraw_amount' LIMIT 1");if($result&&($row=$result->fetch_assoc()))$minimum=max(0.01,(float)$row['value']);}
    if($amount<$minimum)app_api_send(null,9,'Minimum transfer amount is '.number_format($minimum,2));
    $conn->begin_transaction();
    $stmt=$conn->prepare('SELECT invited_wheel_amount FROM shonu_turntable WHERE user_id=? FOR UPDATE');$stmt->bind_param('i',$uid);$stmt->execute();$stmt->bind_result($spinBalance);$found=$stmt->fetch();$stmt->close();
    if(!$found||(float)$spinBalance<$amount)throw new RuntimeException('Insufficient spin balance');
    $stmt=$conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? FOR UPDATE');$stmt->bind_param('i',$uid);$stmt->execute();$stmt->bind_result($walletBefore);$walletFound=$stmt->fetch();$stmt->close();if(!$walletFound)throw new RuntimeException('User wallet was not found');
    $spinAfter=round((float)$spinBalance-$amount,2);$walletAfter=round((float)$walletBefore+$amount,2);
    $stmt=$conn->prepare('UPDATE shonu_turntable SET invited_wheel_amount=? WHERE user_id=? AND invited_wheel_amount>=?');$stmt->bind_param('did',$spinAfter,$uid,$amount);if(!$stmt->execute()||$stmt->affected_rows!==1)throw new RuntimeException('Spin balance update failed');$stmt->close();
    $stmt=$conn->prepare('UPDATE shonu_kaichila SET motta=? WHERE balakedara=?');$stmt->bind_param('di',$walletAfter,$uid);if(!$stmt->execute())throw new RuntimeException('Wallet update failed');$stmt->close();
    $stmt=$conn->prepare('INSERT INTO app_spin_transfers(user_id,amount,balance_before,balance_after,created_at) VALUES (?,?,?,?,NOW())');$stmt->bind_param('iddd',$uid,$amount,$spinBalance,$spinAfter);if(!$stmt->execute())throw new RuntimeException('Spin ledger update failed');$transferId=(int)$conn->insert_id;$stmt->close();
    if(app_table_exists('saas_wallet_ledger')){$key='spin-transfer:'.$transferId;$type='spin_transfer';$stmt=$conn->prepare('INSERT IGNORE INTO saas_wallet_ledger(user_id,entry_key,entry_type,amount,balance_before,balance_after,created_at) VALUES (?,?,?,?,?,?,NOW())');$stmt->bind_param('issddd',$uid,$key,$type,$amount,$walletBefore,$walletAfter);$stmt->execute();$stmt->close();}
    $conn->commit();app_audit('user:'.$uid,'spin_transfer','spin_transfer',(string)$transferId,['amount'=>$amount]);
    app_api_send(['withdrawalId'=>$transferId,'amount'=>$amount,'newBalance'=>$spinAfter,'walletBalance'=>$walletAfter,'withdrawTime'=>date('Y-m-d H:i:s')],0,'Transfer completed successfully');
}catch(Throwable $e){try{$conn->rollback();}catch(Throwable $ignored){}error_log('[spin_transfer] '.$e->getMessage());app_api_send(null,8,'Unable to complete spin transfer',503,8);}
