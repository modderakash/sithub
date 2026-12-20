<?php
require_once __DIR__ . '/_app_api.php';

app_api_game_type_list([
    ['typeID'=>13, 'typeName'=>'Win 1 minute',   'intervalM'=>1,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>4, 'feature'=>'game_TrxWinGo_1M_enabled',  'gameCode'=>'TrxWinGo_1M'],
    ['typeID'=>14, 'typeName'=>'Win 3 minutes',  'intervalM'=>3,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>3, 'feature'=>'game_TrxWinGo_3M_enabled',  'gameCode'=>'TrxWinGo_3M'],
    ['typeID'=>15, 'typeName'=>'Win 5 minutes',  'intervalM'=>5,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>2, 'feature'=>'game_TrxWinGo_5M_enabled',  'gameCode'=>'TrxWinGo_5M'],
    ['typeID'=>16, 'typeName'=>'Win 10 minutes', 'intervalM'=>10, 'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>1, 'feature'=>'game_TrxWinGo_10M_enabled', 'gameCode'=>'TrxWinGo_10M'],
]);
