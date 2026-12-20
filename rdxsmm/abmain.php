<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $enabled = isset($_POST['maintenance_mode']) ? '1' : '0';
    $message = trim((string)($_POST['maintenance_message'] ?? ''));
    $length = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
    if ($length < 5 || $length > 240) {
        admin_flash('error', 'Maintenance message must contain 5–240 characters.');
    } else {
        app_set_setting('maintenance_mode', $enabled, 'General');
        app_set_setting('maintenance_message', $message, 'General');
        admin_audit('maintenance.updated', 'setting', 'maintenance_mode', ['enabled'=>$enabled==='1']);
        admin_flash('success', $enabled === '1' ? 'Maintenance mode activated.' : 'Maintenance mode deactivated.');
    }
    header('Location: abmain.php');
    exit;
}

$enabled = app_setting_bool('maintenance_mode', false);
$message = (string)app_setting('maintenance_message', 'We are improving the platform. Please check back shortly.');
admin_page_header('Site Maintenance', 'settings');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Control the public maintenance experience</h2><p>Maintenance mode immediately replaces the public app with a premium service page while the administrator area remains available.</p></div><div class="card live-mini"><h3>Public website</h3><div class="live-stat"><strong><?= $enabled?'Maintenance':'Online' ?></strong><span><?= $enabled?'Visitors see the service page':'Visitors can use the app' ?></span></div></div></div>
<div class="grid" style="grid-template-columns:minmax(340px,.8fr) minmax(0,1.1fr);align-items:start"><form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><div class="panel-head"><div><h2>Maintenance controls</h2><p>Save the message and status together.</p></div></div><label class="maintenance-toggle"><span><strong>Enable maintenance mode</strong><small>Public traffic receives HTTP 503 with a retry hint.</small></span><span class="switch"><input type="checkbox" name="maintenance_mode" value="1" <?= $enabled?'checked':'' ?>><span class="slider"></span></span></label><div class="field" style="margin-top:17px"><label>Visitor message</label><textarea name="maintenance_message" maxlength="240" required><?= admin_h($message) ?></textarea></div><button class="btn" type="submit"><?= admin_svg_icon('check') ?> Save maintenance settings</button></form><div class="card panel"><div class="panel-head"><div><h2>Visitor preview</h2><p>The live page uses this same dark glass visual system.</p></div></div><div class="maintenance-preview"><span class="pill <?= $enabled?'warning':'enabled' ?>"><?= $enabled?'Scheduled maintenance':'Platform online' ?></span><h2><?= admin_h((string)app_setting('site_title','BDGWin')) ?></h2><p><?= admin_h($message) ?></p></div></div></div>
<style>.maintenance-toggle{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px;border:1px solid var(--admin-border);border-radius:14px;background:rgba(15,23,42,.32)}.maintenance-toggle strong,.maintenance-toggle small{display:block}.maintenance-toggle small{margin-top:4px;color:var(--admin-muted)}.maintenance-preview{padding:32px 23px;text-align:center;border:1px solid rgba(139,92,246,.18);border-radius:19px;background:radial-gradient(circle at 20% 0,rgba(124,58,237,.18),transparent 42%),rgba(7,12,25,.65)}.maintenance-preview h2{margin:18px 0 8px;font-size:30px}.maintenance-preview p{color:var(--admin-muted);line-height:1.65}@media(max-width:850px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
