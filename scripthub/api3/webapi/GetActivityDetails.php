<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
foreach (['bannerId', 'language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
app_api_user();

$bannerId = (int)$body['bannerId'];
$base = '/apiimages/BDGWin/banner/';
$details = [
    71 => [
        'title'=>'Member Recharge Benefits',
        'img'=>json_encode([['Id'=>'recharge-benefits','Url'=>$base . 'Banner_20240514165423deposite.jpg']], JSON_UNESCAPED_SLASHES),
        'coverUrl'=>$base . 'Banner_20240514165423deposite.jpg', 'jumpType'=>3,
    ],
    53 => [
        'title'=>'Win Streak',
        'img'=>'<h3 style="text-align:center"><strong>Win Streak Bonus Rules</strong></h3><img src="' . $base . 'win545.jpg" alt="Win streak" style="width:100%;max-width:1080px;border-radius:8px"><p><strong>1.</strong> Minimum eligible bet: ₹10.</p><p><strong>2.</strong> The streak must continue without skipping a period.</p><p><strong>3.</strong> This activity applies to WinGo unless the current activity notice says otherwise.</p><p><strong>4.</strong> Open the in-app Support Center to submit a claim.</p>',
        'coverUrl'=>$base . 'Banner_20240514165423win.jpg', 'jumpType'=>1,
    ],
    69 => [
        'title'=>'Official Updates',
        'img'=>'<h3 style="text-align:center"><strong>Stay informed</strong></h3><p style="text-align:center">Use Notifications and the in-app Support Center for verified BDGWin announcements. External channels are not treated as official unless an administrator publishes them in the app.</p>',
        'coverUrl'=>$base . 'Banner_20240514165423daily.jpg', 'jumpType'=>1,
    ],
    59 => [
        'title'=>'Lucky Spin',
        'img'=>'<h3 style="text-align:center"><strong>Lucky Spin</strong></h3><img src="' . $base . 'make-a-banner-of-wheel-spin-deposit-now-and-win-ex.png" alt="Lucky spin" style="width:100%;max-width:1080px;border-radius:8px"><p style="text-align:center">Open the in-app activity center to view current prizes and eligibility.</p>',
        'coverUrl'=>$base . 'make-a-banner-of-wheel-spin-deposit-now-and-win-ex.png', 'jumpType'=>1,
    ],
    47 => [
        'title'=>'BDGWin Support Funds',
        'img'=>'<h3 style="text-align:center"><strong>Support Fund Rules</strong></h3><img src="' . $base . 'vip8585.jpg" alt="Support fund" style="width:100%;max-width:1080px;border-radius:8px"><p><strong>1.</strong> Eligibility depends on the currently published activity.</p><p><strong>2.</strong> Submit your request and reference through the in-app Support Center.</p>',
        'coverUrl'=>$base . 'Banner_20240514165423VipReward.jpg', 'jumpType'=>1,
    ],
    66 => [
        'title'=>'BDGWin Agent Program',
        'img'=>'<h3 style="text-align:center"><strong>Agent Program</strong></h3><img src="' . $base . 'Banner_20240514165423Invite.jpg" alt="Agent program" style="width:100%;max-width:1080px;border-radius:8px"><p style="text-align:center">Open Promotion for referral details. Verified agents can access their performance dashboard from the site message link.</p>',
        'coverUrl'=>$base . 'Banner_20240514165423Invite.jpg', 'jumpType'=>1,
    ],
];

if (!isset($details[$bannerId])) {
    app_api_send(null, 7, 'Activity not found', 200, 6);
}
app_api_send($details[$bannerId]);
