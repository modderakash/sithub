<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$legacyTables=['nirvahaka_shonu'=>'Admin accounts','shonu_subjects'=>'Users','shonu_kaichila'=>'Wallets','thevani'=>'Deposits','hintegedukolli'=>'Withdrawals','khate'=>'Bank accounts'];
$v9Tables=['app_settings'=>'Settings','app_deposit_requests'=>'Manual deposits','app_audit_logs'=>'Audit logs','app_support_tickets'=>'Support tickets','app_site_messages'=>'Site messages','app_notifications'=>'Notifications','app_channel_bonus_rules'=>'Channel bonus','app_spin_prizes'=>'Spin prizes','app_spin_daily_grants'=>'Daily spins','app_spin_transfers'=>'Spin transfers','vip'=>'VIP','tb_agent'=>'Agents'];
$legacyOk=[];$v9Ok=[];foreach($legacyTables as $table=>$label)$legacyOk[$table]=app_table_exists($table);foreach($v9Tables as $table=>$label)$v9Ok[$table]=app_table_exists($table);
$schemaVersion=(string)app_setting('control_center_schema_version','Not installed');
$allLegacy=!in_array(false,$legacyOk,true);$allV9=!in_array(false,$v9Ok,true);
admin_page_header('V11 Installation Status','upgrade');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Deployment and database readiness</h2><p>V11 creates its additive control-center tables automatically. It never deletes or renames an original game, wallet or finance table.</p><div class="hero-actions"><a class="btn" href="v9_upgrade.php">Run checks again</a><a class="btn secondary" href="../database/BDG_V9_CONTROL_CENTER.sql" download>Download upgrade SQL</a></div></div><div class="card live-mini"><h3>Schema version</h3><div class="live-stat"><strong><?=admin_h($schemaVersion)?></strong><span><?=$allLegacy&&$allV9?'Ready':'Action required'?></span></div></div></div>
<div class="grid two">
  <div class="card panel"><div class="panel-head"><div><h2>Original database</h2><p>These tables must come from the original BDG database.</p></div><span class="pill <?=$allLegacy?'enabled':'danger'?>"><?=$allLegacy?'Ready':'Missing tables'?></span></div><?php foreach($legacyTables as $table=>$label):?><div class="health-item"><span><?=admin_h($label)?> <small><?=admin_h($table)?></small></span><span class="pill <?=$legacyOk[$table]?'enabled':'danger'?>"><?=$legacyOk[$table]?'Found':'Missing'?></span></div><?php endforeach;?></div>
  <div class="card panel"><div class="panel-head"><div><h2>V11 control center</h2><p>Import the included SQL if the hosting DB user cannot create tables.</p></div><span class="pill <?=$allV9?'enabled':'danger'?>"><?=$allV9?'Ready':'Missing tables'?></span></div><?php foreach($v9Tables as $table=>$label):?><div class="health-item"><span><?=admin_h($label)?> <small><?=admin_h($table)?></small></span><span class="pill <?=$v9Ok[$table]?'enabled':'danger'?>"><?=$v9Ok[$table]?'Found':'Missing'?></span></div><?php endforeach;?></div>
</div>
<div class="card panel" style="margin-top:16px"><div class="panel-head"><div><h2>Safe install order</h2><p>Use this for a new server or an upgrade to V11.</p></div></div><ol><li>Back up the website files and MySQL database.</li><li>Keep the existing <code>admin/conn.php</code> database credentials.</li><li>Upload the V11 files over a staging copy.</li><li>Import <code>database/BDG_V9_CONTROL_CENTER.sql</code> after the original database.</li><li>Open this page again and confirm both columns are green before going live.</li></ol></div>
<?php admin_page_footer(); ?>
