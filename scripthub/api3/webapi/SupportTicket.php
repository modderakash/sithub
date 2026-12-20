<?php
include '../../conn.php';
include '../../functions2.php';
require_once '../../app_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
header('Access-Control-Allow-Credentials: true');
$origin=(string)($_SERVER['HTTP_ORIGIN']??''); if($origin!==''){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');}
if($_SERVER['REQUEST_METHOD']==='OPTIONS'){http_response_code(204);exit;}
date_default_timezone_set((string)app_setting('timezone','Asia/Kolkata'));
$now=date('Y-m-d H:i:s');

if(!app_setting_bool('support_center_enabled',true) || !app_setting_bool('support_ticket_enabled',true)){
    echo json_encode(['code'=>12,'msg'=>'Support tickets are temporarily unavailable','msgCode'=>12,'serviceNowTime'=>$now]);exit;
}

$header=(string)($_SERVER['HTTP_AUTHORIZATION']??'');
$parts=preg_split('/\s+/',trim($header),2);$token=$parts[1]??'';
$valid=[];
if($token!=='' && substr_count($token,'.')===2){try{$valid=json_decode((string)is_jwt_valid($token),true)?:[];}catch(Throwable $e){error_log('[SupportTicket token] '.$e->getMessage());$valid=[];}}
if(($valid['status']??'')!=='Success'){http_response_code(401);echo json_encode(['code'=>4,'msg'=>'Please login first','msgCode'=>2,'serviceNowTime'=>$now]);exit;}
$userId=(int)($valid['payload']['id']??0);if($userId<=0){http_response_code(401);echo json_encode(['code'=>4,'msg'=>'Invalid session','msgCode'=>2,'serviceNowTime'=>$now]);exit;}

$body=json_decode((string)file_get_contents('php://input'),true);if(!is_array($body))$body=[];
$action=(string)($body['action']??'list');

if($action==='categories'){
    $items=[
        ['key'=>'faq','title'=>'FAQ','icon'=>'?'],
        ['key'=>'deposit_not_received','title'=>'Deposit Not Received','icon'=>'₹'],
        ['key'=>'ifsc_modification','title'=>'IFSC Modification','icon'=>'IF'],
        ['key'=>'delete_bank_rebind','title'=>'Delete Withdraw Bank Account and Rebind','icon'=>'▣'],
        ['key'=>'delete_upi_rebind','title'=>'Delete UPI and Rebind','icon'=>'UPI'],
        ['key'=>'withdrawal_problem','title'=>'Withdrawal problem','icon'=>'↗'],
        ['key'=>'change_login_password','title'=>'Change Login Password','icon'=>'⚿'],
        ['key'=>'change_bank_name','title'=>'Change bank name','icon'=>'₹'],
        ['key'=>'usdt_verification','title'=>'USDT verification','icon'=>'T'],
        ['key'=>'delete_usdt_rebind','title'=>'Delete Old USDT Address and Rebind','icon'=>'T'],
        [
    'key'   => 'game_problem',
    'title' => 'Telegram Live Support',
    'icon'  => '◈',
    'url'   => 'https://t.me/babatillu_01'
],
    ];
    echo json_encode(['data'=>$items,'code'=>0,'msg'=>'Succeed','msgCode'=>0,'serviceNowTime'=>$now]);exit;
}

if($action==='create'){
    $category=substr(trim((string)($body['category']??'general')),0,80);
    $subject=substr(trim((string)($body['subject']??'Support request')),0,190);
    $message=trim((string)($body['message']??''));
    $reference=substr(trim((string)($body['reference_no']??'')),0,120);
    $amount=isset($body['amount']) && $body['amount']!=='' ? (float)$body['amount'] : null;
    if($subject===''||$message===''){echo json_encode(['code'=>7,'msg'=>'Please enter request details','msgCode'=>6,'serviceNowTime'=>$now]);exit;}
    $priority=in_array((string)($body['priority']??'normal'),['low','normal','high','urgent'],true)?(string)$body['priority']:'normal';
    $stmt=$conn->prepare("INSERT INTO app_support_tickets(user_id,category,subject,message,reference_no,amount,status,priority,created_at,updated_at) VALUES (?,?,?,?,?,?,'pending',?,NOW(),NOW())");
    if(!$stmt){echo json_encode(['code'=>1,'msg'=>'Unable to create support request','msgCode'=>1,'serviceNowTime'=>$now]);exit;}
    $stmt->bind_param('issssds',$userId,$category,$subject,$message,$reference,$amount,$priority);
    $ok=$stmt->execute();$id=$stmt->insert_id;$stmt->close();
    if(!$ok){echo json_encode(['code'=>1,'msg'=>'Unable to create support request','msgCode'=>1,'serviceNowTime'=>$now]);exit;}
    try{app_log_event('support_ticket_created','info','Support ticket created',['ticket_id'=>$id,'user_id'=>$userId,'category'=>$category]);}catch(Throwable $e){}
    echo json_encode(['data'=>['id'=>$id,'status'=>'pending'],'code'=>0,'msg'=>'Succeed','msgCode'=>0,'serviceNowTime'=>$now]);exit;
}

if($action==='list' && !app_setting_bool('support_progress_query_enabled', true)){echo json_encode(['code'=>8,'msg'=>'Progress query is temporarily disabled','msgCode'=>8,'serviceNowTime'=>$now]);exit;}

if($action==='list'){
    $data=[];$stmt=$conn->prepare('SELECT id,category,subject,message,reference_no,amount,status,priority,admin_note,created_at,updated_at,closed_at FROM app_support_tickets WHERE user_id=? ORDER BY id DESC LIMIT 100');
    if($stmt){$stmt->bind_param('i',$userId);$stmt->execute();$stmt->bind_result($id,$category,$subject,$message,$reference,$amount,$status,$priority,$note,$created,$updated,$closed);while($stmt->fetch()){$data[]=['id'=>$id,'category'=>$category,'subject'=>$subject,'message'=>$message,'reference_no'=>$reference,'amount'=>$amount,'status'=>$status,'priority'=>$priority,'admin_note'=>$note,'created_at'=>$created,'updated_at'=>$updated,'closed_at'=>$closed];}$stmt->close();}
    echo json_encode(['data'=>$data,'code'=>0,'msg'=>'Succeed','msgCode'=>0,'serviceNowTime'=>$now]);exit;
}

echo json_encode(['code'=>7,'msg'=>'Unknown action','msgCode'=>6,'serviceNowTime'=>$now]);
