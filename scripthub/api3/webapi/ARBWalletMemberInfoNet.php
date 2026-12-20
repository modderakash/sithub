<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
app_api_user();
app_api_send([
    'merchantCode'=>'LOCAL', 'memberId'=>null, 'walletActivationStatus'=>0,
    'balance'=>0.0, 'walletAddress'=>null, 'withdrawalRewardRatio'=>null,
    'minimumWithdrawalAmount'=>null, 'maximumWithdrawalAmount'=>null, 'timestamp'=>null,
]);
