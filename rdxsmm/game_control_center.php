<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();
define('SL_NO_API_HEADERS', true);
require_once dirname(__DIR__) . '/saas_lottery/bootstrap.php';

try {
    sl_install_schema();
} catch (Throwable $e) {
    error_log('[game control schema] ' . $e->getMessage());
    admin_flash('error', 'Lottery tables are unavailable. Check the database connection and reload.');
}

$games = [
    'WinGo_30S' => ['title'=>'WinGo 30 Sec','family'=>'WinGo','interval'=>30,'page'=>'wingo10min.php','setting'=>'game_WinGo_30S_enabled','format'=>'Single digit: 0-9'],
    'WinGo_1M'  => ['title'=>'WinGo 1 Min','family'=>'WinGo','interval'=>60,'page'=>'wingo1min.php','setting'=>'game_WinGo_1M_enabled','format'=>'Single digit: 0-9'],
    'WinGo_3M'  => ['title'=>'WinGo 3 Min','family'=>'WinGo','interval'=>180,'page'=>'wingo3min.php','setting'=>'game_WinGo_3M_enabled','format'=>'Single digit: 0-9'],
    'WinGo_5M'  => ['title'=>'WinGo 5 Min','family'=>'WinGo','interval'=>300,'page'=>'wingo5min.php','setting'=>'game_WinGo_5M_enabled','format'=>'Single digit: 0-9'],
    'TrxWinGo_1M'  => ['title'=>'TrxWinGo 1 Min','family'=>'TrxWinGo','interval'=>60,'page'=>'','setting'=>'game_TrxWinGo_1M_enabled','format'=>'Single digit: 0-9'],
    'TrxWinGo_3M'  => ['title'=>'TrxWinGo 3 Min','family'=>'TrxWinGo','interval'=>180,'page'=>'','setting'=>'game_TrxWinGo_3M_enabled','format'=>'Single digit: 0-9'],
    'TrxWinGo_5M'  => ['title'=>'TrxWinGo 5 Min','family'=>'TrxWinGo','interval'=>300,'page'=>'','setting'=>'game_TrxWinGo_5M_enabled','format'=>'Single digit: 0-9'],
    'TrxWinGo_10M' => ['title'=>'TrxWinGo 10 Min','family'=>'TrxWinGo','interval'=>600,'page'=>'','setting'=>'game_TrxWinGo_10M_enabled','format'=>'Single digit: 0-9'],
    'K3_1M'     => ['title'=>'K3 1 Min','family'=>'K3','interval'=>60,'page'=>'k31min.php','setting'=>'game_K3_1M_enabled','format'=>'Three dice: 123 (each 1-6)'],
    'K3_3M'     => ['title'=>'K3 3 Min','family'=>'K3','interval'=>180,'page'=>'k33min.php','setting'=>'game_K3_3M_enabled','format'=>'Three dice: 123 (each 1-6)'],
    'K3_5M'     => ['title'=>'K3 5 Min','family'=>'K3','interval'=>300,'page'=>'k35min.php','setting'=>'game_K3_5M_enabled','format'=>'Three dice: 123 (each 1-6)'],
    'K3_10M'    => ['title'=>'K3 10 Min','family'=>'K3','interval'=>600,'page'=>'k310min.php','setting'=>'game_K3_10M_enabled','format'=>'Three dice: 123 (each 1-6)'],
    'D5_1M'     => ['title'=>'5D 1 Min','family'=>'D5','interval'=>60,'page'=>'5d1min.php','setting'=>'game_D5_1M_enabled','format'=>'Five digits: 01234'],
    'D5_3M'     => ['title'=>'5D 3 Min','family'=>'D5','interval'=>180,'page'=>'5d3min.php','setting'=>'game_D5_3M_enabled','format'=>'Five digits: 01234'],
    'D5_5M'     => ['title'=>'5D 5 Min','family'=>'D5','interval'=>300,'page'=>'5d5min.php','setting'=>'game_D5_5M_enabled','format'=>'Five digits: 01234'],
    'D5_10M'    => ['title'=>'5D 10 Min','family'=>'D5','interval'=>600,'page'=>'5d10min.php','setting'=>'game_D5_10M_enabled','format'=>'Five digits: 01234'],
    'MotoRace_1M' => ['title'=>'Moto Racing 1 Min','family'=>'MotoRace','interval'=>60,'page'=>'','setting'=>'game_MotoRace_1M_enabled','format'=>'Ranks 1-10: 1,2,3,4,5,6,7,8,9,10'],
];

$gamePermissionMap = [
    'WinGo'=>'wingomanager', 'TrxWinGo'=>'trxwingomanager', 'K3'=>'k3manager',
    'D5'=>'5dmanager', 'MotoRace'=>'motoracingmanager',
];
$allGames = $games;
$games = array_filter($allGames, static function (array $game) use ($gamePermissionMap): bool {
    return admin_permission_can((string)($gamePermissionMap[$game['family']] ?? ''));
});
if (!$games) {
    admin_permission_deny();
}
$visibleGameCount = count($games);
$visibleFamilies = array_values(array_unique(array_column($games, 'family')));
$firstGameCode = (string)array_key_first($games);

function game_control_redirect($gameCode)
{
    header('Location: game_control_center.php#' . rawurlencode((string)$gameCode));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $gameCode = (string)($_POST['game_code'] ?? '');
    if (isset($allGames[$gameCode]) && !isset($games[$gameCode])) {
        admin_permission_deny();
    }
    if (!isset($games[$gameCode])) {
        admin_flash('error', 'Invalid game selected.');
        game_control_redirect('top');
    }
    $action = (string)($_POST['action'] ?? 'save_control');

    if ($action === 'save_control') {
        $enabled = !empty($_POST['enabled']);
        $source = 'api';
        $url = '';
        $timeout = max(1, min(20, (int)($_POST['api_timeout_seconds'] ?? 5)));
        $lock = max(0, min(20, (int)($_POST['lock_before_close_seconds'] ?? 2)));
        $manual = false;
        $saved = app_update_game_control($gameCode, [
            'enabled'=>$enabled,'result_source'=>$source,'api_url'=>$url,
            'api_timeout_seconds'=>$timeout,'lock_before_close_seconds'=>$lock,
            'manual_override_enabled'=>$manual,
        ]);
        app_set_setting($games[$gameCode]['setting'], $enabled ? '1' : '0', 'Lottery & Game');
        $featureValue = $enabled ? '1' : '0';
        $featureKey = $games[$gameCode]['setting'];
        $sync = $conn->prepare('INSERT INTO saas_lottery_settings(setting_key,setting_value,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()');
        if ($sync) {
            $sync->bind_param('ss', $featureKey, $featureValue);
            $sync->execute();
            $sync->close();
        }
        admin_audit('game_control_update', 'game', $gameCode, ['enabled'=>$enabled,'source'=>$source,'lock'=>$lock,'manual'=>$manual]);
        admin_flash($saved ? 'success' : 'error', $saved ? $games[$gameCode]['title'] . ' control saved.' : 'Control could not be saved.');
        game_control_redirect($gameCode);
    }

    if ($action === 'save_result') {
        admin_audit('game_result_override_blocked', 'game', $gameCode, ['reason'=>'real_feed_lock']);
        admin_flash('error', 'Manual result control is disabled. This game is locked to the real draw feed.');
        game_control_redirect($gameCode);
    }
}

$state = [];
foreach ($games as $code => $game) {
    $control = app_game_control($code);
    $clock = null;
    try {
        $clock = sl_provider_current($code);
    } catch (Throwable $e) {
        error_log('[game control clock] ' . $e->getMessage());
    }
    $issue = $clock ? (string)$clock['current']['issueNumber'] : 'REAL FEED UNAVAILABLE';
    $nextIssue = $clock ? (string)$clock['next']['issueNumber'] : '';
    $prediction = 'REAL FEED';
    $state[$code] = ['control'=>$control,'issue'=>$issue,'next_issue'=>$nextIssue,'prediction'=>$prediction];
}

admin_page_header('Game Control Center', 'gamecontrol');
?>
<div id="top" class="hero-strip">
 <article class="card hero-card"><span class="badge"><?=admin_svg_icon('game')?> Real-feed game operations</span><h2>All SaaS lottery results are locked to the real feed.</h2><p><?=number_format($visibleGameCount)?> game mode<?=($visibleGameCount===1?'':'s')?> across <?=admin_h(implode(', ', $visibleFamilies))?> use the authoritative period and result feed. Manual result selection, local random results and provider switching are disabled.</p><div class="hero-actions"><a class="btn" href="#<?=admin_h($firstGameCode)?>"><?=admin_svg_icon('game')?> Manage Games</a><a class="btn secondary" href="../" target="_blank"><?=admin_svg_icon('external')?> Open User Site</a></div></article>
 <article class="card live-mini"><h3>Runtime status</h3><div class="live-stat"><div><span>Betting</span><strong><?=app_setting_bool('betting_enabled',true)?'ON':'OFF'?></strong></div><div style="text-align:right"><span>Result sync</span><strong><?=app_setting_bool('result_sync_enabled',true)?'ON':'OFF'?></strong></div></div><div class="health-item" style="margin-top:18px"><span>Server time</span><span id="serverClock" class="pill enabled">--:--:--</span></div></article>
</div>

<div class="grid game-control-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:16px">
<?php foreach ($games as $code => $game): $st=$state[$code]; $ctl=$st['control']; $userUrl='../#/saasLottery/'.$game['family'].'?gameCode='.rawurlencode($code).'&lottery='.rawurlencode($game['family']); ?>
<article id="<?=admin_h($code)?>" class="card panel game-control-card" data-interval="<?=$game['interval']?>">
 <div class="panel-head"><div><h2><?=admin_h($game['title'])?></h2><p><?=admin_h($code)?> · <?=number_format($game['interval']/60,2)?> minute interval</p></div><span class="pill <?=((int)$ctl['enabled']===1)?'enabled':'disabled'?>"><?=((int)$ctl['enabled']===1)?'Enabled':'Disabled'?></span></div>
 <div class="metric-row" style="grid-template-columns:repeat(3,1fr);margin-bottom:15px"><div class="metric-box"><span>Current issue</span><strong style="font-size:12px"><?=admin_h($st['issue'])?></strong></div><div class="metric-box"><span>Countdown</span><strong class="roundCountdown" style="font-size:20px">--</strong></div><div class="metric-box"><span>Result source</span><strong style="font-size:16px;word-break:break-all"><?=admin_h($st['prediction'])?></strong></div></div>
 <form method="post"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="action" value="save_control"><input type="hidden" name="game_code" value="<?=admin_h($code)?>"><div class="form-grid">
   <div class="field"><label>Game status</label><label class="switch"><input type="checkbox" name="enabled" value="1" <?=((int)$ctl['enabled']===1)?'checked':''?>><span class="slider"></span></label></div>
   <div class="field"><label>Result source</label><input value="REAL FEED (LOCKED)" readonly></div>
   <div class="field"><label>Bet lock before close</label><input type="number" min="0" max="20" name="lock_before_close_seconds" value="<?=admin_h($ctl['lock_before_close_seconds'])?>"></div>
   <div class="field"><label>API timeout (seconds)</label><input type="number" min="1" max="20" name="api_timeout_seconds" value="<?=admin_h($ctl['api_timeout_seconds'])?>"></div>
 </div><div class="actions" style="margin-top:14px"><button class="btn" type="submit"><?=admin_svg_icon('check')?> Save Control</button><a class="btn secondary" href="<?=admin_h($userUrl)?>" target="_blank"><?=admin_svg_icon('external')?> User Game</a></div></form>
 <small style="display:block;color:#71809f;margin-top:14px">Manual result control is permanently disabled for this SaaS game.</small>
 </article>
<?php endforeach;?>
</div>
<script>
(function(){
  let serverEpoch=Math.floor(Date.now()/1000), syncedAt=Date.now();
  async function syncServer(){try{const r=await fetch('servertime.php?ts='+Date.now(),{cache:'no-store'});const j=await r.json();if(Number(j.serverTime)>0){serverEpoch=Number(j.serverTime);syncedAt=Date.now();}}catch(e){}}
  function nowEpoch(){return serverEpoch+Math.floor((Date.now()-syncedAt)/1000)}
  function tick(){const now=nowEpoch(),clock=document.getElementById('serverClock');if(clock)clock.textContent=new Date(now*1000).toLocaleTimeString();document.querySelectorAll('.game-control-card').forEach(card=>{const interval=Number(card.dataset.interval||60);let left=interval-(now%interval);if(left===interval)left=0;const m=Math.floor(left/60),sec=left%60,el=card.querySelector('.roundCountdown');if(el)el.textContent=String(m).padStart(2,'0')+':'+String(sec).padStart(2,'0');});}
  syncServer().then(tick);setInterval(tick,1000);setInterval(syncServer,15000);
})();
</script>
<style>@media(max-width:900px){.game-control-grid{grid-template-columns:1fr!important}}@media(max-width:560px){.game-control-card .metric-row{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
