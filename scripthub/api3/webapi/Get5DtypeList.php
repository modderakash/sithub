<?php
require_once __DIR__ . '/_app_api.php';

app_api_game_type_list([
    ['typeID'=>5, 'typeName'=>'5D 1 Minute',   'intervalM'=>1,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>1, 'feature'=>'game_D5_1M_enabled',  'gameCode'=>'D5_1M'],
    ['typeID'=>6, 'typeName'=>'5D 3 Minutes',  'intervalM'=>3,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>2, 'feature'=>'game_D5_3M_enabled',  'gameCode'=>'D5_3M'],
    ['typeID'=>7, 'typeName'=>'5D 5 Minutes',  'intervalM'=>5,  'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>3, 'feature'=>'game_D5_5M_enabled',  'gameCode'=>'D5_5M'],
    ['typeID'=>8, 'typeName'=>'5D 10 Minutes', 'intervalM'=>10, 'scope'=>'1|10|100|1000', 'betMultiple'=>'1|5|10|20|50|100', 'sort'=>4, 'feature'=>'game_D5_10M_enabled', 'gameCode'=>'D5_10M'],
]);
