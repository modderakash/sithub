<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$user = app_api_user();
if (!app_setting_bool('live_chat_enabled', true) || !app_setting_bool('customer_service_live_chat_enabled', true)) {
    app_api_send(null, 403, 'Live chat is disabled', 200);
}
$input = app_api_input();
$action = (string)($input['action'] ?? 'bootstrap');
$uid = (int)$user['id'];

function chat_session_query(mysqli $conn, int $uid, bool $openOnly): ?array
{
    $where = $openOnly ? " AND status='open'" : '';
    $stmt = $conn->prepare('SELECT id,user_id,subject,status,last_message_at,closed_by,created_at,closed_at FROM app_chat_sessions WHERE user_id=?' . $where . ' ORDER BY id DESC LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $id=$userId=$subject=$status=$last=$closedBy=$created=$closedAt=null;
    $stmt->bind_result($id,$userId,$subject,$status,$last,$closedBy,$created,$closedAt);
    $found = $stmt->fetch();
    $stmt->close();
    return $found ? [
        'id'=>(int)$id,'user_id'=>(int)$userId,'subject'=>(string)$subject,
        'status'=>(string)$status,'last_message_at'=>(string)$last,'closed_by'=>$closedBy,
        'created_at'=>(string)$created,'closed_at'=>$closedAt,
    ] : null;
}

function chat_get_open_session(mysqli $conn, int $uid): ?array
{
    return chat_session_query($conn, $uid, true);
}

function chat_get_latest_session(mysqli $conn, int $uid): ?array
{
    return chat_session_query($conn, $uid, false);
}

function chat_create_session(mysqli $conn, int $uid, string $subject='Support'): array
{
    $stmt = $conn->prepare("INSERT INTO app_chat_sessions(user_id,subject,status,last_message_at,created_at) VALUES (?,?,'open',NOW(),NOW())");
    if (!$stmt) app_api_send(null, 500, 'Unable to start chat', 500);
    $stmt->bind_param('is', $uid, $subject);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return ['id'=>(int)$id,'user_id'=>$uid,'subject'=>$subject,'status'=>'open','last_message_at'=>date('Y-m-d H:i:s'),'created_at'=>date('Y-m-d H:i:s'),'closed_at'=>null];
}

function chat_messages(mysqli $conn, int $sid): array
{
    $stmt = $conn->prepare('SELECT id,sender_type,message_type,message_text,attachment_path,context_type,context_id,created_at FROM app_chat_messages WHERE session_id=? ORDER BY id ASC LIMIT 300');
    if (!$stmt) return [];
    $stmt->bind_param('i', $sid);
    $stmt->execute();
    $id=$senderType=$messageType=$messageText=$attachmentPath=$contextType=$contextId=$createdAt=null;
    $stmt->bind_result($id,$senderType,$messageType,$messageText,$attachmentPath,$contextType,$contextId,$createdAt);
    $out = [];
    while ($stmt->fetch()) {
        $out[] = ['id'=>(int)$id,'sender_type'=>(string)$senderType,'message_type'=>(string)$messageType,'message_text'=>$messageText,'attachment_path'=>$attachmentPath,'context_type'=>$contextType,'context_id'=>$contextId,'created_at'=>(string)$createdAt];
    }
    $stmt->close();
    return $out;
}

$session = chat_get_open_session($conn, $uid);
if ($action === 'bootstrap') {
    // Preserve a closed transcript until the user actually starts a new chat.
    // This prevents each poll after an admin close from creating empty sessions.
    if (!$session) $session = chat_get_latest_session($conn, $uid);
    if (!$session) $session = chat_create_session($conn, $uid, 'Customer Support');
    $profile = ['userId'=>$uid,'mobile'=>(string)($user['mobile'] ?? ''),'balance'=>0.0];
    try {
        if (app_table_exists('shonu_kaichila')) {
            $wallet = $conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? LIMIT 1');
            if ($wallet) {
                $wallet->bind_param('i', $uid);
                $wallet->execute();
                $walletBalance = null;
                $wallet->bind_result($walletBalance);
                if ($wallet->fetch() && is_numeric($walletBalance)) $profile['balance'] = (float)$walletBalance;
                $wallet->close();
            }
        }
    } catch (Throwable $e) {
        error_log('[LiveChat profile] ' . $e->getMessage());
    }
    app_api_send(['session'=>$session,'messages'=>chat_messages($conn,(int)$session['id']),'user'=>$profile]);
}

if ($action === 'send') {
    // Sending after a close intentionally starts a fresh support session.
    if (!$session) $session = chat_create_session($conn, $uid, 'Customer Support');
    $sid = (int)$session['id'];
    $text = trim((string)($input['message'] ?? ''));
    $maxLength = max(100, min(5000, (int)app_setting('chat_max_message_length', '2000')));
    if ($text === '' || app_api_text_length($text) > $maxLength) app_api_send(null, 7, 'Message is invalid', 200);
    $rate = $conn->prepare("SELECT COUNT(*) FROM app_chat_messages WHERE session_id=? AND sender_type='user' AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)");
    if ($rate) {
        $rate->bind_param('i', $sid);
        $rate->execute();
        $rate->bind_result($recentMessages);
        $rate->fetch();
        $rate->close();
        if ((int)$recentMessages >= 20) app_api_send(null, 10, 'Please wait before sending more messages', 429, 10);
    }
    $contextType = preg_replace('/[^a-z_]/', '', (string)($input['context_type'] ?? ''));
    $contextRaw = trim((string)($input['context_id'] ?? ''));
    $contextId = function_exists('mb_substr') ? mb_substr($contextRaw, 0, 100, 'UTF-8') : substr($contextRaw, 0, 100);
    $allowed = ['order'=>'chat_order_context_enabled','deposit'=>'chat_deposit_context_enabled','withdraw'=>'chat_withdraw_context_enabled','bonus'=>'chat_bonus_context_enabled'];
    if ($contextType !== '' && (!isset($allowed[$contextType]) || !app_setting_bool($allowed[$contextType], true))) {
        $contextType = '';
        $contextId = '';
    }
    $sender='user'; $senderId=(string)$uid; $type='text';
    $stmt=$conn->prepare('INSERT INTO app_chat_messages(session_id,sender_type,sender_id,message_type,message_text,context_type,context_id,created_at) VALUES (?,?,?,?,?,?,?,NOW())');
    if (!$stmt) app_api_send(null, 500, 'Unable to send message', 500);
    $stmt->bind_param('issssss',$sid,$sender,$senderId,$type,$text,$contextType,$contextId);
    $stmt->execute();
    $id=$stmt->insert_id;
    $stmt->close();
    $touch=$conn->prepare('UPDATE app_chat_sessions SET last_message_at=NOW() WHERE id=?');
    $touch->bind_param('i',$sid); $touch->execute(); $touch->close();
    app_api_send(['messageId'=>(int)$id,'sessionId'=>$sid]);
}

if ($action === 'close') {
    if (!$session) app_api_send(['closed'=>true]);
    if (!app_setting_bool('chat_user_close_enabled', true)) app_api_send(null,403,'Only an administrator can close this chat',200);
    $sid=(int)$session['id']; $by='user:'.$uid;
    $stmt=$conn->prepare("UPDATE app_chat_sessions SET status='closed',closed_by=?,closed_at=NOW(),last_message_at=NOW() WHERE id=? AND status='open'");
    $stmt->bind_param('si',$by,$sid); $stmt->execute(); $stmt->close();
    app_api_send(['closed'=>true]);
}

app_api_send(null, 7, 'Invalid chat action', 200);
