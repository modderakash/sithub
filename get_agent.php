<?php
require_once __DIR__ . '/scripthub/api/webapi/_app_api.php';
app_api_require_post();
$user = app_api_user();

if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>$secure, 'httponly'=>true, 'samesite'=>'Lax']);
    session_start();
}

$isAgent = false;
try {
    $stmt = $conn->prepare('SELECT id FROM tb_agent WHERE userid=? AND status=1 LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $agentRowId = null;
        $stmt->bind_result($agentRowId);
        $isAgent = $stmt->fetch();
        $stmt->close();
    }
} catch (Throwable $error) {
    error_log('[agent handshake] ' . $error->getMessage());
}

if ($isAgent) {
    session_regenerate_id(true);
    $_SESSION['agent_user_id'] = (int)$user['id'];
    $_SESSION['agent_token_hash'] = hash('sha256', (string)$user['akshinak']);
    $_SESSION['agent_last_activity'] = time();
    $_SESSION['agent_csrf'] = bin2hex(random_bytes(32));
}

http_response_code($isAgent ? 200 : 403);
echo json_encode(['res'=>$isAgent ? '1' : '0'], JSON_UNESCAPED_SLASHES);
exit;
