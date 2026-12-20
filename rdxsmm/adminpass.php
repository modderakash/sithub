<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    try {
        if (strlen($new) < 8 || strlen($new) > 200 || !hash_equals($new, $confirm)) throw new RuntimeException('New passwords must match and contain at least 8 characters.');
        $adminId = (int)($_SESSION['unohs'] ?? 0);
        $stmt = $conn->prepare('SELECT guptapada FROM nirvahaka_shonu WHERE unohs=? AND sthiti=1 LIMIT 1');
        if (!$stmt) throw new RuntimeException('Unable to verify the administrator account.');
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $stmt->bind_result($stored);
        $found = $stmt->fetch();
        $stmt->close();
        $stored = (string)$stored;
        $valid = $found && app_password_matches($current, $stored);
        if (!$valid) throw new RuntimeException('Current password is incorrect.');
        if ((preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($new))) || (($stored[0] ?? '') === '$' && password_verify($new, $stored))) throw new RuntimeException('Choose a password different from the current one.');

        $hash = app_password_value($conn, $new, 'nirvahaka_shonu', 'guptapada');
        $stmt = $conn->prepare('UPDATE nirvahaka_shonu SET guptapada=? WHERE unohs=?');
        if (!$stmt) throw new RuntimeException('Unable to update the password.');
        $stmt->bind_param('si', $hash, $adminId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Password was not changed.');
        $stmt->close();
        session_regenerate_id(true);
        admin_audit('admin.password.changed', 'admin', (string)$adminId);
        admin_flash('success', 'Administrator password updated successfully.');
    } catch (Throwable $error) {
        admin_flash('error', $error->getMessage());
    }
    header('Location: adminpass.php');
    exit;
}

admin_page_header('Administrator Password', 'security');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Protect your control-center credentials</h2><p>Verify the current password before replacing it. A fresh session ID is issued after a successful change.</p></div><div class="card live-mini"><h3>Security</h3><div class="live-stat"><strong>Protected</strong><span>CSRF validation · audited update</span></div></div></div>
<div class="grid" style="grid-template-columns:minmax(330px,620px) minmax(260px,.7fr);align-items:start">
  <form method="post" class="card form-card" autocomplete="off"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><div class="panel-head"><div><h2>Change password</h2><p>Use at least 8 characters and avoid reused passwords.</p></div></div><div class="field"><label>Current password</label><input type="password" name="current_password" maxlength="200" autocomplete="current-password" required></div><div class="form-grid"><div class="field"><label>New password</label><input type="password" name="new_password" minlength="8" maxlength="200" autocomplete="new-password" required></div><div class="field"><label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" maxlength="200" autocomplete="new-password" required></div></div><button class="btn" type="submit"><?= admin_svg_icon('health') ?> Update password securely</button></form>
  <div class="card panel"><h2>Security checklist</h2><div class="stack-list"><div><?= admin_svg_icon('check') ?><span><strong>Unique password</strong><small>Do not reuse a user or email password.</small></span></div><div><?= admin_svg_icon('check') ?><span><strong>Private account</strong><small>Create separate admin users for team members.</small></span></div><div><?= admin_svg_icon('check') ?><span><strong>Audit trail</strong><small>Password changes are recorded without storing the password.</small></span></div></div></div>
</div>
<style>.stack-list{display:grid;gap:12px;margin-top:18px}.stack-list>div{display:flex;gap:10px;padding:12px;border:1px solid var(--admin-border);border-radius:13px;background:rgba(15,23,42,.28)}.stack-list svg{width:18px;color:#34d399}.stack-list span,.stack-list small{display:block}.stack-list small{margin-top:3px;color:var(--admin-muted)}@media(max-width:820px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
