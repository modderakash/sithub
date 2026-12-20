<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$user = app_api_user();
if (!app_setting_bool('live_chat_enabled', true) || !app_setting_bool('customer_service_live_chat_enabled', true) || !app_setting_bool('chat_png_upload_enabled', true)) {
    app_api_send(null, 12, 'Image upload is disabled', 200, 12);
}
$uid = (int)$user['id'];
$session = $conn->prepare("SELECT id FROM app_chat_sessions WHERE user_id=? AND status='open' ORDER BY id DESC LIMIT 1");
$sid = 0;
if ($session) {
    $session->bind_param('i', $uid);
    $session->execute();
    $existingId = null;
    $session->bind_result($existingId);
    if ($session->fetch()) {
        $sid = (int)$existingId;
    }
    $session->close();
}
if ($sid < 1) {
    $session = $conn->prepare("INSERT INTO app_chat_sessions(user_id,subject,status,last_message_at,created_at) VALUES (?,'Customer Support','open',NOW(),NOW())");
    if (!$session) {
        app_api_send(null, 8, 'Unable to start chat', 500, 8);
    }
    $session->bind_param('i', $uid);
    $session->execute();
    $sid = (int)$session->insert_id;
    $session->close();
}

$rate = $conn->prepare("SELECT COUNT(*) FROM app_chat_messages WHERE session_id=? AND sender_type='user' AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)");
if ($rate) {
    $rate->bind_param('i', $sid);
    $rate->execute();
    $rate->bind_result($recentUploads);
    $rate->fetch();
    $rate->close();
    if ((int)$recentUploads >= 20) {
        app_api_send(null, 10, 'Please wait before uploading another image', 429, 10);
    }
}

$file = $_FILES['image'] ?? null;
if (!$file || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    app_api_send(null, 7, 'PNG image is required', 200);
}
$max = max(1, (int)app_setting('chat_max_upload_mb', '2')) * 1024 * 1024;
if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > $max) {
    app_api_send(null, 7, 'Image is empty or too large', 200);
}
$tmp = (string)($file['tmp_name'] ?? '');
if ($tmp === '' || !is_uploaded_file($tmp)) {
    app_api_send(null, 7, 'Invalid image upload', 200);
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
    app_api_send(null, 7, 'Only a valid PNG image is allowed', 200);
}
try {
    $name = bin2hex(random_bytes(16)) . '.png';
} catch (Throwable $error) {
    app_api_send(null, 8, 'Unable to prepare secure image storage', 500, 8);
}
$dir = dirname(__DIR__, 3) . '/uploads/chat';
if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
    app_api_send(null, 8, 'Upload directory is unavailable', 500, 8);
}
$absolutePath = $dir . '/' . $name;
if (!move_uploaded_file($tmp, $absolutePath)) {
    app_api_send(null, 8, 'Unable to save image', 500, 8);
}
@chmod($absolutePath, 0644);
$path = '/uploads/chat/' . $name;

$sender = 'user';
$senderId = (string)$uid;
$type = 'image';
$stmt = $conn->prepare('INSERT INTO app_chat_messages(session_id,sender_type,sender_id,message_type,attachment_path,created_at) VALUES (?,?,?,?,?,NOW())');
if (!$stmt) {
    @unlink($absolutePath);
    app_api_send(null, 8, 'Unable to save chat image', 500, 8);
}
$stmt->bind_param('issss', $sid, $sender, $senderId, $type, $path);
$saved = $stmt->execute();
$id = (int)$stmt->insert_id;
$stmt->close();
if (!$saved) {
    @unlink($absolutePath);
    app_api_send(null, 8, 'Unable to save chat image', 500, 8);
}
$touch = $conn->prepare('UPDATE app_chat_sessions SET last_message_at=NOW() WHERE id=? AND user_id=?');
if ($touch) {
    $touch->bind_param('ii', $sid, $uid);
    $touch->execute();
    $touch->close();
}
app_api_send(['messageId' => $id, 'path' => $path]);
