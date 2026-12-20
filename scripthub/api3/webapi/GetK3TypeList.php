<?php
require_once __DIR__ . '/_app_api.php';

app_api_game_type_list([
    ['typeID'=>9,  'typeName'=>'K3 1 Minute',  'intervalM'=>1,  'scope'=>'5|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>1, 'feature'=>'game_K3_1M_enabled',  'gameCode'=>'K3_1M'],
    ['typeID'=>10, 'typeName'=>'K3 3 Minutes', 'intervalM'=>3,  'scope'=>'5|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>2, 'feature'=>'game_K3_3M_enabled',  'gameCode'=>'K3_3M'],
    ['typeID'=>11, 'typeName'=>'K3 5 Minutes', 'intervalM'=>5,  'scope'=>'5|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>3, 'feature'=>'game_K3_5M_enabled',  'gameCode'=>'K3_5M'],
    ['typeID'=>12, 'typeName'=>'K3 10 Minutes','intervalM'=>10, 'scope'=>'5|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>4, 'feature'=>'game_K3_10M_enabled', 'gameCode'=>'K3_10M'],
]);
