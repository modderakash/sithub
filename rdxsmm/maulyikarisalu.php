<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';
app_install_schema($conn);
app_security_headers();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php');
    exit;
}

$now = time();
$windowStarted = (int)($_SESSION['admin_login_window'] ?? 0);
if ($windowStarted < 1 || $now - $windowStarted > 900) {
    $_SESSION['admin_login_window'] = $now;
    $_SESSION['admin_login_attempts'] = 0;
}
if ((int)($_SESSION['admin_login_attempts'] ?? 0) >= 8) {
    header('Location: index.php?locked=1');
    exit;
}

$csrf = (string)($_POST['csrf'] ?? '');
if (empty($_SESSION['admin_login_csrf']) || $csrf === '' || !hash_equals((string)$_SESSION['admin_login_csrf'], $csrf)) {
    $_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
    header('Location: index.php?err=1');
    exit;
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 200) {
    $_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
    header('Location: index.php?err=1');
    exit;
}

try {
    $stmt = $conn->prepare("SELECT unohs,nirvahaka_hesaru,guptapada FROM nirvahaka_shonu WHERE nirvahaka_hesaru=? AND sthiti='1' LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Admin authentication query is unavailable.');
    }
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $adminId = null;
    $adminName = null;
    $storedPassword = null;
    $stmt->bind_result($adminId, $adminName, $storedPassword);
    $found = $stmt->fetch();
    $stmt->close();

    $storedPassword = (string)$storedPassword;
    $validPassword = $found && app_password_matches($password, $storedPassword);
    if (!$found) {
        // Keep missing-user timing closer to a real password verification.
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    }

    if ($found && $validPassword) {
        if (app_password_needs_upgrade($conn, $storedPassword, 'nirvahaka_shonu', 'guptapada')) {
            try {
                $modernHash = app_password_value($conn, $password, 'nirvahaka_shonu', 'guptapada');
                $upgrade = $conn->prepare('UPDATE nirvahaka_shonu SET guptapada=? WHERE unohs=?');
                if ($upgrade) {
                    $upgrade->bind_param('si', $modernHash, $adminId);
                    $upgrade->execute();
                    $upgrade->close();
                }
            } catch (Throwable $upgradeError) {
                error_log('[admin password rehash] ' . $upgradeError->getMessage());
            }
        }
        session_regenerate_id(true);
        $_SESSION['unohs'] = (string)$adminId;
        $_SESSION['nirvahaka_hesaru'] = (string)$adminName;
        $_SESSION['admin_last_activity'] = $now;
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
        unset($_SESSION['admin_login_csrf'], $_SESSION['admin_login_attempts'], $_SESSION['admin_login_window']);
        app_audit((string)$adminName, 'admin.login.success', 'admin', (string)$adminId);
        $permissions = admin_permissions_load($conn, (int)$adminId);
        if (!admin_permission_can_any(admin_permission_keys())) {
            app_audit((string)$adminName, 'admin.login.no_permissions', 'admin', (string)$adminId);
            $_SESSION = [];
            session_destroy();
            header('Location: index.php?nopermission=1');
            exit;
        }
        header('Location: ' . admin_permission_landing());
        exit;
    }
} catch (Throwable $error) {
    error_log('[admin login] ' . $error->getMessage());
}

$_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
app_audit($username !== '' ? $username : 'unknown', 'admin.login.failed', 'admin', null);
header('Location: index.php?' . ((int)$_SESSION['admin_login_attempts'] >= 8 ? 'locked=1' : 'err=1'));
exit;
