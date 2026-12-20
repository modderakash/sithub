<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();
$links=[['manage_user.php','Users','User account management','fa-users'],['deposit_update.php','Legacy deposits','Existing deposit approval tools','fa-arrow-down'],['manage_withdraw.php','Withdrawals','Withdrawal review and processing','fa-arrow-up'],['wingo10min.php','WinGo manager','Legacy game administration','fa-dice'],['manage_support.php','Support tools','Existing support management','fa-headset'],['addgiftcode.php','Gift codes','Bonus and promotion tools','fa-gift'],['manage_salary.php','Salary / commission','Existing commission tools','fa-chart-pie'],['addadmin.php','Admin accounts','Administrator permissions','fa-user-shield']];
admin_page_header('Legacy Admin Modules','legacy');
?>
<div class="panel-head"><div><h2>Existing admin functions preserved</h2><p>The original <code>main</code> admin package was installed as the project <code>admin</code> folder. These legacy modules remain available alongside the new Control Center.</p></div></div><div class="quick-grid" style="grid-template-columns:repeat(4,minmax(0,1fr))"><?php foreach($links as $l): ?><a class="card quick-link" href="<?= admin_h($l[0]) ?>"><i class="fa-solid <?= admin_h($l[3]) ?>"></i><strong><?= admin_h($l[1]) ?></strong><span><?= admin_h($l[2]) ?></span></a><?php endforeach; ?></div><style>@media(max-width:1000px){.quick-grid{grid-template-columns:repeat(2,1fr)!important}}@media(max-width:560px){.quick-grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
