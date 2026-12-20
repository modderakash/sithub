<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
app_api_user();

if (!app_setting_bool('betting_enabled', true)) {
    app_api_send([]);
}

function category_has_enabled_game(array $games): bool
{
    foreach ($games as $game) {
        [$feature, $code] = $game;
        $control = app_game_control($code);
        if (app_setting_bool($feature, true) && (int)($control['enabled'] ?? 1) === 1) {
            return true;
        }
    }
    return false;
}

$categories = [
    [
        'id'=>1, 'categoryCode'=>'Win Go', 'categoryName'=>'WinGo', 'state'=>1, 'sort'=>9,
        'categoryImg'=>'/ossimg.bdg123456.com/BDGWin/lotterycategory/lotterycategory_20240321194458iceq.png',
        'gameCode'=>'WinGo_30S',
        'games'=>[
            ['game_WinGo_30S_enabled','WinGo_30S'], ['game_WinGo_1M_enabled','WinGo_1M'],
            ['game_WinGo_3M_enabled','WinGo_3M'], ['game_WinGo_5M_enabled','WinGo_5M'],
        ],
    ],
    [
        'id'=>9, 'categoryCode'=>'MotoRace', 'categoryName'=>'Moto Race', 'state'=>1, 'sort'=>8,
        'categoryImg'=>'/ossimg.bdg123456.com/BDGWin/lotterycategory/lotterycategory_20250516034354gi1v.png',
        'gameCode'=>'MotoRace_1M', 'games'=>[['game_MotoRace_1M_enabled','MotoRace_1M']],
    ],
    [
        'id'=>2, 'categoryCode'=>'K3', 'categoryName'=>'K3', 'state'=>1, 'sort'=>6,
        'categoryImg'=>'/ossimg.bdg123456.com/BDGWin/lotterycategory/lotterycategory_20240321194451en5o.png',
        'gameCode'=>'K3_1M',
        'games'=>[
            ['game_K3_1M_enabled','K3_1M'], ['game_K3_3M_enabled','K3_3M'],
            ['game_K3_5M_enabled','K3_5M'], ['game_K3_10M_enabled','K3_10M'],
        ],
    ],
    [
        'id'=>3, 'categoryCode'=>'5D', 'categoryName'=>'5D', 'state'=>1, 'sort'=>5,
        'categoryImg'=>'/ossimg.bdg123456.com/BDGWin/lotterycategory/lotterycategory_20240321194510h9i1.png',
        'gameCode'=>'D5_1M',
        'games'=>[
            ['game_D5_1M_enabled','D5_1M'], ['game_D5_3M_enabled','D5_3M'],
            ['game_D5_5M_enabled','D5_5M'], ['game_D5_10M_enabled','D5_10M'],
        ],
    ],
    [
        'id'=>4, 'categoryCode'=>'Trx Win Go', 'categoryName'=>'TrxWinGo', 'state'=>1, 'sort'=>4,
        'categoryImg'=>'/assets/png/trx-8c63cfbf.png',
        'gameCode'=>'TrxWinGo_1M',
        'games'=>[
            ['game_TrxWinGo_1M_enabled','TrxWinGo_1M'], ['game_TrxWinGo_3M_enabled','TrxWinGo_3M'],
            ['game_TrxWinGo_5M_enabled','TrxWinGo_5M'], ['game_TrxWinGo_10M_enabled','TrxWinGo_10M'],
        ],
    ],
];

$data = [];
foreach ($categories as $category) {
    if (!category_has_enabled_game($category['games'])) {
        continue;
    }
    unset($category['games']);
    $category['wingoAmount'] = null;
    $category['k3Amount'] = null;
    $category['fiveDAmount'] = null;
    $category['trxWingoAmount'] = null;
    $category['motoRaceAmount'] = null;
    $category['videoWinGoAmount'] = null;
    $data[] = $category;
}
app_api_send($data);
