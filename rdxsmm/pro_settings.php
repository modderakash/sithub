<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();
$defaults = app_default_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    foreach ($defaults as $group => $settings) {
        foreach ($settings as $key => $default) {
            $isBoolean = in_array((string)$default, ['0','1'], true);
            $value = $isBoolean ? (isset($_POST['settings'][$key]) ? '1' : '0') : trim((string)($_POST['settings'][$key] ?? $default));
            if (strlen($value) > 500) $value = substr($value, 0, 500);
            app_set_setting($key, $value, $group);
            if (preg_match('/^game_((?:WinGo|TrxWinGo|K3|D5|MotoRace)_[A-Za-z0-9]+)_enabled$/', $key, $match)) {
                $gameCode = (string)$match[1];
                $control = app_game_control($gameCode);
                $control['enabled'] = $value === '1' ? 1 : 0;
                app_update_game_control($gameCode, $control);
                if (app_table_exists('saas_lottery_settings')) {
                    $stmt=$conn->prepare('INSERT INTO saas_lottery_settings(setting_key,setting_value,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()');
                    if ($stmt) {
                        $stmt->bind_param('ss',$key,$value); $stmt->execute(); $stmt->close();
                    }
                }
            }
        }
    }
    app_audit(admin_name(),'settings.updated','settings',null,['count'=>array_sum(array_map('count',$defaults))]);
    admin_flash('success','Control Center settings saved successfully.');
    header('Location: pro_settings.php'); exit;
}

admin_page_header('Control Center','settings');
?>
<form method="post" class="card form-card">
<input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
<div class="panel-head"><div><h2>Advanced platform controls</h2><p>Every switch is stored in the database and core controls are wired into wallet, lottery, chat, payment and security modules.</p></div><button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save all settings</button></div>
<?php foreach ($defaults as $group => $settings): ?>
<section class="setting-group">
  <h2><?= admin_h($group) ?> <span class="pill"><?= count($settings) ?> controls</span></h2>
  <div class="setting-grid">
  <?php foreach ($settings as $key => $default): $value=(string)app_setting($key,$default); $isBoolean=in_array((string)$default,['0','1'],true); ?>
    <div class="setting-item">
      <div class="setting-top"><strong><?= admin_h(str_replace('_',' ',$key)) ?></strong>
      <?php if ($isBoolean): ?><label class="switch"><input type="checkbox" name="settings[<?= admin_h($key) ?>]" value="1" <?= $value==='1'?'checked':'' ?>><span class="slider"></span></label><?php endif; ?>
      </div>
      <?php if (!$isBoolean): ?><div class="text-value"><input class="input" type="text" name="settings[<?= admin_h($key) ?>]" value="<?= admin_h($value) ?>"></div><?php else: ?><small style="color:#71809f;display:block;margin-top:8px">Database-backed on/off control</small><?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<div class="actions" style="justify-content:flex-end"><button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save all settings</button></div>
</form>
<?php admin_page_footer(); ?>
