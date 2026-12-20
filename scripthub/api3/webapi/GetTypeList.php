<?php
require_once __DIR__ . '/_app_api.php';

app_api_game_type_list([
    ['typeID'=>4, 'typeName'=>'Win 30 seconds', 'intervalM'=>0.5, 'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>4, 'feature'=>'game_WinGo_30S_enabled', 'gameCode'=>'WinGo_30S'],
    ['typeID'=>1, 'typeName'=>'Win 1 minute',   'intervalM'=>1,   'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>3, 'feature'=>'game_WinGo_1M_enabled',  'gameCode'=>'WinGo_1M'],
    ['typeID'=>2, 'typeName'=>'Win 3 minutes',  'intervalM'=>3,   'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>2, 'feature'=>'game_WinGo_3M_enabled',  'gameCode'=>'WinGo_3M'],
    ['typeID'=>3, 'typeName'=>'Win 5 minutes',  'intervalM'=>5,   'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>1, 'feature'=>'game_WinGo_5M_enabled',  'gameCode'=>'WinGo_5M'],
]);
