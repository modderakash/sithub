<?php
require_once dirname(__DIR__, 2) . '/saas_lottery/bootstrap.php';

$action = isset($_GET['action']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_GET['action']) : '';
$input = sl_input();

try {
    sl_install_schema();
    $user = sl_require_user();

    switch ($action) {
        case 'GetGameList':
            sl_ok(sl_game_list());
            break;

        case 'GetGameInfo':
            $gameCode = sl_game_code($input);
            sl_ok(sl_game_info($gameCode));
            break;

        case 'GetUserInfo':
            sl_ok(array(
                'userId' => (int) $user['id'],
                'tenantId' => 1,
                'agentCode' => 'LOCAL',
                'sysCurrency' => 'INR',
                'state' => 1,
                'tenantAccount' => (string) $user['id'],
                'isOpenFollow' => false,
                'skin' => 'blackGoldStyle',
                'skinColor' => '#d7ad55'
            ));
            break;

        case 'GetBalance':
            sl_ok(array('balance' => sl_wallet_balance((int) $user['id'])));
            break;

        case 'WinGoBet':
        case 'TrxWinGoBet':
        case 'K3Bet':
        case 'D5Bet':
        case 'MotoRaceBet':
            sl_ok(sl_place_bet($user, $input), 402);
            break;

        case 'GetHistoryIssuePage':
            $gameCode = sl_game_code($input);
            sl_ok(sl_history_page($gameCode, $input));
            break;

        case 'GetRecordPage':
            sl_ok(sl_record_page((int) $user['id'], $input));
            break;

        case 'GetWinLossResult':
            sl_ok(sl_win_loss((int) $user['id'], $input));
            break;

        case 'GetTrendStatistics':
            $gameCode = sl_game_code($input);
            sl_ok(sl_trend($gameCode));
            break;

        case 'GetBetLimit':
            $gameCode = sl_game_code($input);
            sl_ok(sl_bet_limits($gameCode));
            break;

        case 'GetGameIntroduce':
            $gameCode = sl_game_code($input);
            sl_ok(sl_game_introduce($gameCode));
            break;

        case 'GetDragonList':
        case 'GetFollowPlanList':
        case 'GetHistoryFollowRecordPageList':
            sl_ok(array('list' => array(), 'pageNo' => 1, 'totalPage' => 0, 'totalCount' => 0));
            break;

        case 'GetFollowRule':
        case 'GetFollowRecord':
            sl_ok(null);
            break;

        case 'AddFollowRecord':
        case 'StopFollowRecord':
            sl_fail(405, 'Follow betting is not enabled for these games', 405, 200);
            break;

        case 'VideoWinGoBet':
            sl_fail(405, 'This lottery family is not enabled', 405, 200);
            break;

        default:
            sl_fail(404, 'Unknown lottery action', 404, 404);
    }
} catch (Throwable $e) {
    error_log('[saas-lottery] ' . $e->getMessage());
    sl_fail(500, 'Lottery service is temporarily unavailable', 500, 500);
}
