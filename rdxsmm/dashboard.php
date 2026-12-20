<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$hasUsers = app_table_exists('shonu_subjects');
$hasWallet = app_table_exists('shonu_kaichila');
$hasDeposits = app_table_exists('thevani');
$hasWithdrawals = app_table_exists('hintegedukolli');
$hasBets = app_table_exists('saas_lottery_bets');

$totalUsers = $hasUsers ? admin_scalar('SELECT COUNT(*) FROM shonu_subjects', 0) : 0;
$activeUsers = ($hasUsers && app_column_exists('shonu_subjects', 'status'))
    ? admin_scalar('SELECT COUNT(*) FROM shonu_subjects WHERE status=1', 0)
    : $totalUsers;
$bannedUsers = max(0, $totalUsers - $activeUsers);
$walletBalance = $hasWallet ? admin_scalar('SELECT COALESCE(SUM(motta),0) FROM shonu_kaichila', 0) : 0;

$userDateColumn = $hasUsers && app_column_exists('shonu_subjects', 'createdate');
$depositDateColumn = $hasDeposits && app_column_exists('thevani', 'dinankavannuracisi');
$withdrawDateColumn = $hasWithdrawals && app_column_exists('hintegedukolli', 'dinankavannuracisi');
$depositStatusColumn = $hasDeposits && app_column_exists('thevani', 'sthiti');
$withdrawStatusColumn = $hasWithdrawals && app_column_exists('hintegedukolli', 'sthiti');

$todayJoin = $userDateColumn ? admin_scalar('SELECT COUNT(*) FROM shonu_subjects WHERE DATE(createdate)=CURDATE()', 0) : 0;
$todayRecharge = $depositDateColumn
    ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM thevani WHERE DATE(dinankavannuracisi)=CURDATE()" . ($depositStatusColumn ? " AND sthiti='1'" : ''), 0)
    : 0;
$todayWithdrawal = $withdrawDateColumn
    ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM hintegedukolli WHERE DATE(dinankavannuracisi)=CURDATE()" . ($withdrawStatusColumn ? " AND sthiti='1'" : ''), 0)
    : 0;
$pendingRecharge = ($hasDeposits && $depositStatusColumn) ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM thevani WHERE sthiti='0'", 0) : 0;
$successRecharge = $hasDeposits ? admin_scalar('SELECT COALESCE(SUM(motta),0) FROM thevani' . ($depositStatusColumn ? " WHERE sthiti='1'" : ''), 0) : 0;
$totalWithdrawal = $hasWithdrawals ? admin_scalar('SELECT COALESCE(SUM(motta),0) FROM hintegedukolli' . ($withdrawStatusColumn ? " WHERE sthiti='1'" : ''), 0) : 0;
$withdrawalRequests = ($hasWithdrawals && $withdrawStatusColumn) ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM hintegedukolli WHERE sthiti='0'", 0) : 0;
$todayBet = ($hasBets && app_column_exists('saas_lottery_bets', 'stake') && app_column_exists('saas_lottery_bets', 'created_at'))
    ? admin_scalar('SELECT COALESCE(SUM(stake),0) FROM saas_lottery_bets WHERE DATE(created_at)=CURDATE()', 0)
    : 0;
$todayWin = ($hasBets && app_column_exists('saas_lottery_bets', 'payout') && app_column_exists('saas_lottery_bets', 'created_at'))
    ? admin_scalar('SELECT COALESCE(SUM(payout),0) FROM saas_lottery_bets WHERE DATE(created_at)=CURDATE()', 0)
    : 0;
$todayProfit = $todayBet - $todayWin;

$chartLabels = [];
$chartDeposits = [];
$chartWithdrawals = [];
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
    $day = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
    $safeDay = $conn->real_escape_string($day);
    $chartLabels[] = date('M d', strtotime($day));
    $chartDeposits[] = $depositDateColumn
        ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM thevani WHERE DATE(dinankavannuracisi)='$safeDay'" . ($depositStatusColumn ? " AND sthiti='1'" : ''), 0)
        : 0;
    $chartWithdrawals[] = $withdrawDateColumn
        ? admin_scalar("SELECT COALESCE(SUM(motta),0) FROM hintegedukolli WHERE DATE(dinankavannuracisi)='$safeDay'" . ($withdrawStatusColumn ? " AND sthiti='1'" : ''), 0)
        : 0;
}

$money = static function (float $value): string {
    return '₹' . number_format($value, 2);
};

$topCards = [
    ['Total Users', number_format($totalUsers), 'All registered users', 'icon-head', 'purple', 'manage_user.php', 'users'],
    ['Active Users', number_format($activeUsers), 'Active accounts', 'icon-circle-check', 'green', 'manage_user.php', 'users'],
    ['Banned Users', number_format($bannedUsers), 'Suspended accounts', 'icon-ban', 'red', 'bannedusers.php', 'users'],
    ['Wallet Balance', $money($walletBalance), 'Total user balance', 'icon-stack', 'blue', 'finance_center.php', 'finance'],
];
$topCards = array_values(array_filter($topCards, static fn(array $card): bool => admin_permission_can($card[6])));

$metrics = [
    ["Today's Join", number_format($todayJoin), 'New registrations', 'icon-circle-plus', 'purple', 'manage_user.php', 'users'],
    ["Today's Recharge", $money($todayRecharge), 'Total recharge today', 'icon-inbox', 'green', 'deposit_update.php', 'finance'],
    ["Today's Withdrawal", $money($todayWithdrawal), 'Total withdrawals today', 'icon-outbox', 'orange', 'manage_withdraw.php', 'finance'],
    ['User Balance', $money($walletBalance), 'Total user wallet', 'icon-stack', 'blue', 'finance_center.php', 'finance'],
    ['Total Users', number_format($totalUsers), 'All registered users', 'icon-head', 'purple', 'manage_user.php', 'users'],
    ['Pending Recharge', $money($pendingRecharge), 'Awaiting approval', 'icon-clock', 'red', 'deposit_update.php', 'finance'],
    ['Success Recharge', $money($successRecharge), 'Completed recharges', 'icon-circle-check', 'green', 'deposit_update.php', 'finance'],
    ['Total Withdrawal', $money($totalWithdrawal), 'Total withdrawal amount', 'icon-briefcase', 'orange', 'withdraw_accept_list.php', 'finance'],
    ['Withdrawal Requests', $money($withdrawalRequests), 'Pending withdrawals', 'icon-watch', 'red', 'manage_withdraw.php', 'finance'],
    ["Today's Total Bet", $money($todayBet), 'Total bets placed', 'icon-bar-graph', 'purple', 'reports.php', 'dashboard'],
    ["Today's Total Win", $money($todayWin), 'Total winnings paid', 'icon-ribbon', 'green', 'reports.php', 'dashboard'],
    ["Today's Profit", $money($todayProfit), 'Net profit today', 'icon-bar-graph-2', $todayProfit >= 0 ? 'blue' : 'red', 'reports.php', 'dashboard'],
];
$metrics = array_values(array_filter($metrics, static fn(array $metric): bool => admin_permission_can($metric[6])));

admin_page_header('Dashboard', 'dashboard');
?>
<div class="video-dashboard">
  <section class="dashboard-hero">
    <div class="dashboard-hero-copy">
      <span class="eyebrow"><i></i> LIVE OPERATIONS</span>
      <h1>BABA TILLU IS BACK,</h1>
      <p>Monitor finance, users, games and support from one secure control center.</p>
    </div>
    <div class="dashboard-hero-actions">
      <?php if(admin_permission_can('finance')): ?><a href="deposits.php"><?= admin_svg_icon('deposit') ?><span><small>Review</small>Deposits</span></a>
      <a href="withdrawals.php"><?= admin_svg_icon('withdraw') ?><span><small>Review</small>Withdrawals</span></a><?php endif; ?>
      <?php if(admin_permission_can('support')): ?><a href="live_chat.php"><?= admin_svg_icon('chat') ?><span><small>Open</small>Live Chat</span></a><?php endif; ?>
    </div>
  </section>
  <div class="dashboard-top-cards">
    <?php foreach ($topCards as $card): ?>
      <a class="video-stat-card" href="<?= admin_h($card[5]) ?>">
        <div class="video-stat-copy"><span><?= admin_h($card[0]) ?></span><strong><?= admin_h($card[1]) ?></strong><small><?= admin_svg_icon($card[3]) ?> <?= admin_h($card[2]) ?></small></div>
        <div class="video-stat-icon tone-<?= admin_h($card[4]) ?>"><?= admin_svg_icon($card[3]) ?></div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="dashboard-chart-grid">
    <article class="video-chart-card profit-card">
      <header><?= admin_svg_icon('pie') ?><h2>Profit Distribution</h2></header>
      <div class="profit-chart-wrap"><canvas id="profitChart"></canvas></div>
      <div class="profit-legend"><span><b class="profit"></b>Profit</span><span><b class="loss"></b>Loss</span><span><b class="commission"></b>Commission</span></div>
      <div class="profit-today"><span>Profit Today</span><strong class="<?= $todayProfit < 0 ? 'negative' : '' ?>"><?= admin_h($money($todayProfit)) ?></strong></div>
    </article>

    <article class="video-chart-card finance-chart-card">
      <header><?= admin_svg_icon('chart') ?><h2>Deposit vs Withdraw (Last 7 Days)</h2></header>
      <div class="finance-chart-wrap"><canvas id="financeChart"></canvas></div>
    </article>
  </div>

  <div class="dashboard-metric-grid">
    <?php foreach ($metrics as $metric): ?>
      <a class="video-metric-card" href="<?= admin_h($metric[5]) ?>">
        <div><span><?= admin_h($metric[0]) ?></span><strong class="tone-text-<?= admin_h($metric[4]) ?>"><?= admin_h($metric[1]) ?></strong><small><?= admin_h($metric[2]) ?></small></div>
        <?= admin_svg_icon($metric[3], 'admin-svg-icon metric-svg tone-text-' . admin_h($metric[4])) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<script src="vendors/chart.js/Chart.min.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  var profitValue = <?= json_encode(max(0, $todayProfit)) ?>;
  var lossValue = <?= json_encode(max(0, $todayWin)) ?>;
  var commissionValue = 0;
  var hasProfitData = profitValue + lossValue + commissionValue > 0;
  var profitCanvas = document.getElementById('profitChart');
  var financeCanvas = document.getElementById('financeChart');

  if (profitCanvas) {
    new Chart(profitCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Profit', 'Loss', 'Commission'],
        datasets: [{
          data: hasProfitData ? [profitValue, lossValue, commissionValue] : [1, 0, 0],
          backgroundColor: ['#23c878', '#ff5a63', '#f6bd3f'],
          borderWidth: 0,
          hoverBorderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutoutPercentage: 72,
        legend: { display: false },
        tooltips: { enabled: hasProfitData }
      }
    });
  }

  if (financeCanvas) {
    new Chart(financeCanvas, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartLabels, JSON_UNESCAPED_SLASHES) ?>,
        datasets: [
          { label: 'Deposit', data: <?= json_encode($chartDeposits) ?>, backgroundColor: '#25c679', borderColor: '#25c679', borderWidth: 0, maxBarThickness: 25 },
          { label: 'Withdraw', data: <?= json_encode($chartWithdrawals) ?>, backgroundColor: '#ff5b62', borderColor: '#ff5b62', borderWidth: 0, maxBarThickness: 25 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, fontColor: '#687083', fontSize: 11, padding: 18 } },
        tooltips: { mode: 'index', intersect: false },
        scales: {
          xAxes: [{ gridLines: { color: 'rgba(98,107,128,.10)', drawBorder: false }, ticks: { fontColor: '#7c8496', fontSize: 10 } }],
          yAxes: [{ gridLines: { color: 'rgba(98,107,128,.10)', drawBorder: false }, ticks: { beginAtZero: true, fontColor: '#7c8496', fontSize: 10, callback: function (value) { return '₹' + Number(value).toLocaleString('en-IN'); } }, scaleLabel: { display: true, labelString: 'Amount (₹)', fontColor: '#7c8496', fontSize: 10 } }]
        }
      }
    });
  }
})();
</script>
<?php admin_page_footer(); ?>
