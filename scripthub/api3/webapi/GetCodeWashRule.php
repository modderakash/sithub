<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request();
$rules = '<h3>Betting rebate rules</h3>'
    . '<p>Eligible settled betting turnover is accumulated automatically. A minimum turnover of 100 is required for one-click rebate.</p>'
    . '<p>VIP 0-2: 0.05%; VIP 3-5: 0.10%; VIP 6-8: 0.15%; VIP 9: 0.20%; VIP 10: 0.30%.</p>'
    . '<p>Every successful claim is recorded in Rebate history and the claimed turnover is reset atomically.</p>';
app_api_send(['washRules'=>$rules], 0, 'Succeed', 200, 0);

