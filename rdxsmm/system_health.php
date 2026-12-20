<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();
$checks=[];
$add=function($name,$ok,$detail)use(&$checks){$checks[]=['name'=>$name,'ok'=>(bool)$ok,'detail'=>$detail];};
$add('Database connection',isset($conn)&&$conn instanceof mysqli&&!$conn->connect_errno,$conn->connect_errno?'Connection unavailable':'Connected · MySQL '.($conn->server_info??''));
foreach(['app_settings','app_payment_methods','app_chat_sessions','app_deposit_requests','saas_wingo_bets','saas_wingo_results'] as $table)$add('Table: '.$table,app_table_exists($table),app_table_exists($table)?'Ready':'Missing — auto installer will retry');
$add('Online heartbeat endpoint',is_file(dirname(__DIR__).'/scripthub/api/webapi/UpdateOnlineStatus.php'),'scripthub/api/webapi/UpdateOnlineStatus.php');
$add('Winner animation asset',is_file(dirname(__DIR__).'/assets/json/win_animation-5kyrcu_e.json'),'assets/json/win_animation-5kyrcu_e.json');
$add('Chat uploads writable',is_writable(dirname(__DIR__).'/uploads/chat'),'uploads/chat');
$add('Deposit uploads writable',is_writable(dirname(__DIR__).'/uploads/deposit_receipts'),'uploads/deposit_receipts');
$add('PHP version',version_compare(PHP_VERSION,'8.1','>='),'PHP '.PHP_VERSION);
$settingCount=admin_scalar('SELECT COUNT(*) FROM app_settings',0);$add('Advanced controls',$settingCount>=50,(int)$settingCount.' settings installed');
$pendingOld=app_table_exists('saas_wingo_bets')?admin_scalar("SELECT COUNT(*) FROM saas_wingo_bets WHERE status='pending' AND created_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)",0):0;$add('Settlement queue',$pendingOld==0,$pendingOld==0?'No stale pending bets':(int)$pendingOld.' stale pending bets need result sync review');
$okCount=count(array_filter($checks,fn($c)=>$c['ok']));
admin_page_header('System Health','health');
?>
<div class="grid kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))"><article class="card kpi"><div class="icon"><i class="fa-solid fa-shield-halved"></i></div><p>Health checks passing</p><strong><?= $okCount ?>/<?= count($checks) ?></strong><small>Core deployment validation</small></article><article class="card kpi"><div class="icon"><i class="fa-solid fa-sliders"></i></div><p>Control settings</p><strong><?= (int)$settingCount ?></strong><small>Database-backed controls</small></article><article class="card kpi"><div class="icon"><i class="fa-solid fa-hourglass-half"></i></div><p>Stale settlements</p><strong><?= (int)$pendingOld ?></strong><small>Older than 5 minutes</small></article></div>
<div class="card panel"><div class="panel-head"><div><h2>Deployment diagnostics</h2><p>Checks designed to catch common cPanel 404, missing table, upload and settlement issues.</p></div><a class="btn secondary" href="system_health.php"><i class="fa-solid fa-rotate"></i> Run again</a></div><div class="health-list"><?php foreach($checks as $c): ?><div class="health-item"><div class="health-meta"><span class="health-icon <?= $c['ok']?'':'bad' ?>"><i class="fa-solid <?= $c['ok']?'fa-check':'fa-xmark' ?>"></i></span><div><strong><?= admin_h($c['name']) ?></strong><div style="color:#7f8ca7;font-size:11px;margin-top:3px"><?= admin_h($c['detail']) ?></div></div></div><span class="pill <?= $c['ok']?'enabled':'disabled' ?>"><?= $c['ok']?'PASS':'CHECK' ?></span></div><?php endforeach; ?></div></div>
<?php admin_page_footer(); ?>
