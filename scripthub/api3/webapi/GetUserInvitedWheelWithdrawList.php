<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$input=app_api_input();$user=app_api_user();$uid=(int)$user['id'];$page=max(1,(int)($input['pageNo']??1));$size=max(1,min(50,(int)($input['pageSize']??10)));$offset=($page-1)*$size;
try{
    $stmt=$conn->prepare('SELECT COUNT(*) FROM app_spin_transfers WHERE user_id=?');$stmt->bind_param('i',$uid);$stmt->execute();$stmt->bind_result($total);$stmt->fetch();$stmt->close();$total=(int)$total;
    $stmt=$conn->prepare('SELECT id,amount,balance_after,created_at FROM app_spin_transfers WHERE user_id=? ORDER BY id DESC LIMIT ? OFFSET ?');$stmt->bind_param('iii',$uid,$size,$offset);$stmt->execute();$result=$stmt->get_result();$list=[];while($result&&($row=$result->fetch_assoc()))$list[]=['id'=>(int)$row['id'],'withdrawID'=>(int)$row['id'],'amount'=>(float)$row['amount'],'withdrawAmount'=>(float)$row['amount'],'balance'=>(float)$row['balance_after'],'status'=>'completed','createTime'=>(string)$row['created_at']];$stmt->close();
    app_api_send(['list'=>$list,'pageNo'=>$page,'totalPage'=>$total?(int)ceil($total/$size):0,'totalCount'=>$total]);
}catch(Throwable $e){app_api_send(null,8,'Unable to load transfer history');}
