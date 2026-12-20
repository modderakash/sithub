<?php
require_once __DIR__ . '/core/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (!admin_is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'message'=>'Admin session expired']);
    exit;
}
$timeout = max(10, (int)app_setting('admin_session_timeout_minutes', '60')) * 60;
$last = (int)($_SESSION['admin_last_activity'] ?? time());
if (time() - $last > $timeout) {
    session_unset();
    session_destroy();
    http_response_code(401);
    echo json_encode(['ok'=>false,'message'=>'Admin session expired']);
    exit;
}
$_SESSION['admin_last_activity'] = time();

try {
    $sessions = [];
    $hasUsers = app_table_exists('shonu_subjects');
    $hasWallet = app_table_exists('shonu_kaichila');
    $mobileSelect = $hasUsers ? ',u.mobile' : ",'' AS mobile";
    $walletSelect = $hasWallet ? ',COALESCE((SELECT k.motta FROM shonu_kaichila k WHERE k.balakedara=c.user_id LIMIT 1),0) AS wallet_balance' : ',0 AS wallet_balance';
    $userJoin = $hasUsers ? ' LEFT JOIN shonu_subjects u ON u.id=c.user_id ' : ' ';
    $sql = 'SELECT c.*' . $mobileSelect . $walletSelect . ' FROM app_chat_sessions c' . $userJoin . " ORDER BY (c.status='open') DESC,c.last_message_at DESC LIMIT 150";
    $result = $conn->query($sql);
    while ($result && ($row = $result->fetch_assoc())) $sessions[] = $row;

    $selectedId = max(0, (int)($_GET['session'] ?? 0));
    $selected = null;
    $messages = [];
    if ($selectedId > 0) {
        $selectedSql = 'SELECT c.*' . $mobileSelect . $walletSelect . ' FROM app_chat_sessions c' . $userJoin . ' WHERE c.id=' . $selectedId . ' LIMIT 1';
        $selectedResult = $conn->query($selectedSql);
        $selected = $selectedResult ? $selectedResult->fetch_assoc() : null;
        if ($selected) {
            $messageResult = $conn->query('SELECT id,session_id,sender_type,sender_id,message_type,message_text,attachment_path,context_type,context_id,created_at FROM app_chat_messages WHERE session_id=' . $selectedId . ' ORDER BY id ASC LIMIT 300');
            while ($messageResult && ($message = $messageResult->fetch_assoc())) $messages[] = $message;
        }
    }
    echo json_encode(['ok'=>true,'sessions'=>$sessions,'selected'=>$selected,'messages'=>$messages,'serverTime'=>time()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[admin live chat feed] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'message'=>'Unable to load live chat']);
}
