<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$input=app_api_input();app_api_require_signature($input);$user=app_api_user();$uid=(int)$user['id'];
$type=(int)($input['type']??-1);if(!in_array($type,[-1,1,2,3,4,21],true))$type=-1;
$page=max(1,(int)($input['pageNo']??1));$size=max(1,min(100,(int)($input['pageSize']??10)));$offset=($page-1)*$size;
$start=trim((string)($input['startDate']??''));$end=trim((string)($input['endDate']??''));
$start=preg_match('/^\d{4}-\d{2}-\d{2}/',$start)?substr($start,0,10).' 00:00:00':'';
$end=preg_match('/^\d{4}-\d{2}-\d{2}/',$end)?substr($end,0,10).' 23:59:59':'';

try{
    $where='balakedara=? AND (?=-1 OR madari=?) AND (?=\'\' OR dinankavannuracisi>=?) AND (?=\'\' OR dinankavannuracisi<=?)';
    $stmt=$conn->prepare('SELECT COUNT(*) FROM hintegedukolli WHERE '.$where);$stmt->bind_param('iiissss',$uid,$type,$type,$start,$start,$end,$end);$stmt->execute();$stmt->bind_result($total);$stmt->fetch();$stmt->close();$total=(int)$total;
    $stmt=$conn->prepare('SELECT shonu,motta,remarks,dinankavannuracisi,madari,sthiti,dharavahi FROM hintegedukolli WHERE '.$where.' ORDER BY shonu DESC LIMIT ? OFFSET ?');$stmt->bind_param('iiissssii',$uid,$type,$type,$start,$start,$end,$end,$size,$offset);$stmt->execute();$result=$stmt->get_result();$list=[];
    $channelNames=[1=>'BANK CARD',2=>'UPI',3=>'USDT',4=>'WALLET',21=>'ARPAY'];
    while($result&&($row=$result->fetch_assoc())){$status=(int)$row['sthiti'];$statusText=$status===1?'Completed':($status===2?'Rejected':'Processing');$channel=(int)$row['madari'];$list[]=['withdrawID'=>(int)$row['shonu'],'type'=>$channel,'withdrawNumber'=>(string)$row['dharavahi'],'withdrawName'=>$channelNames[$channel]??'WITHDRAWAL','price'=>(float)$row['motta'],'addTime'=>(string)$row['dinankavannuracisi'],'realityAmount'=>(float)$row['motta'],'remark'=>(string)($row['remarks']??''),'state'=>$status,'thirdpartyState'=>$status,'stateText'=>$statusText,'thirdpartyStateText'=>$statusText];}
    $stmt->close();app_api_send(['list'=>$list,'pageNo'=>$page,'totalPage'=>$total?(int)ceil($total/$size):0,'totalCount'=>$total]);
}catch(Throwable $e){app_api_send(null,6,'Unable to load withdrawal history');}
