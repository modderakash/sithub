<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secureCookie = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwardedProto === 'https';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secureCookie,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
require_once dirname(__DIR__) . '/conn.php';
require_once dirname(__DIR__, 2) . '/scripthub/app_core.php';

try {
    app_install_schema($conn);
} catch (Throwable $e) {
    // Optional control-center schema must never take the legacy admin offline.
    error_log('[admin bootstrap schema] ' . $e->getMessage());
}
try {
    app_security_headers();
} catch (Throwable $e) {
    error_log('[admin bootstrap headers] ' . $e->getMessage());
}

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['unohs']);
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: index.php');
        exit;
    }
    $timeout = max(10, (int)app_setting('admin_session_timeout_minutes', '60')) * 60;
    $last = (int)($_SESSION['admin_last_activity'] ?? time());
    if (time() - $last > $timeout) {
        session_unset();
        session_destroy();
        header('Location: index.php?expired=1');
        exit;
    }
    $_SESSION['admin_last_activity'] = time();
}

function admin_name(): string
{
    return (string)($_SESSION['nirvahaka_hesaru'] ?? 'Administrator');
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): void
{
    if (!app_setting_bool('csrf_enabled', true)) {
        return;
    }
    $token = (string)($_POST['csrf'] ?? '');
    if ($token === '' || !hash_equals(admin_csrf_token(), $token)) {
        http_response_code(419);
        exit('Security token expired. Please refresh and try again.');
    }
}

function admin_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_excerpt($value, int $limit = 110): string
{
    $text = trim((string)$value);
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $limit, '…', 'UTF-8');
    }
    return strlen($text) > $limit ? substr($text, 0, max(0, $limit - 3)) . '...' : $text;
}

function admin_scalar(string $sql, float $default = 0): float
{
    global $conn;
    try {
        $result = $conn->query($sql);
        if (!$result) {
            return $default;
        }
        $row = $result->fetch_row();
        return isset($row[0]) && is_numeric($row[0]) ? (float)$row[0] : $default;
    } catch (Throwable $e) {
        error_log('[admin_scalar] ' . $e->getMessage());
        return $default;
    }
}

function admin_table_scalar(string $table, string $sql, float $default = 0): float
{
    return app_table_exists($table) ? admin_scalar($sql, $default) : $default;
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_take_flash(): ?array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return is_array($flash) ? $flash : null;
}

function admin_upload_png(array $file): ?string
{
    if (!app_setting_bool('chat_png_upload_enabled', true)) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }
    $max = max(1, (int)app_setting('chat_max_upload_mb', '2')) * 1024 * 1024;
    if ((int)($file['size'] ?? 0) > $max) {
        throw new RuntimeException('PNG file is too large.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Invalid upload.');
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmp);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type($tmp);
    }
    $image = @getimagesize($tmp);
    if ($mime !== 'image/png' || !is_array($image) || ($image[2] ?? 0) !== IMAGETYPE_PNG || (int)$image[0] > 8000 || (int)$image[1] > 8000) {
        throw new RuntimeException('Only valid PNG images are allowed.');
    }
    $name = bin2hex(random_bytes(16)) . '.png';
    $dir = dirname(__DIR__, 2) . '/uploads/chat';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Upload directory is not available.');
    }
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }
    @chmod($dest, 0644);
    return '/uploads/chat/' . $name;
}


function admin_audit(string $action, ?string $entityType = null, ?string $entityId = null, array $metadata = []): void
{
    try {
        app_audit(admin_name(), $action, $entityType, $entityId, $metadata);
    } catch (Throwable $e) {
        error_log('[admin_audit] ' . $e->getMessage());
    }
}

function admin_notify_user(?int $userId, string $title, string $message, string $type = 'general'): void
{
    global $conn;
    try {
        if (!app_table_exists('app_notifications')) return;
        $stmt = $conn->prepare('INSERT INTO app_notifications(user_id,title,message,type,enabled,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())');
        if (!$stmt) return;
        $stmt->bind_param('isss', $userId, $title, $message, $type);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('[admin_notify_user] ' . $e->getMessage());
    }
}

function admin_user_exists(int $userId): bool
{
    global $conn;
    if ($userId < 1 || !app_table_exists('shonu_subjects')) return false;
    try {
        $stmt = $conn->prepare('SELECT id FROM shonu_subjects WHERE id=? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows === 1;
        $stmt->close();
        return $exists;
    } catch (Throwable $e) {
        return false;
    }
}
