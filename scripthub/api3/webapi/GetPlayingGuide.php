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

$guide = '<section class="playing-guide">'
    . '<h2>1. Create and protect your account</h2><p>Register with your mobile number, choose a strong password, confirm the terms, and never share login or payment credentials.</p>'
    . '<h2>2. Play a lottery round</h2><p>Open a game, select an available interval, review its rules and closing timer, choose an option and confirm the stake. Submitted bets appear in My Game Record.</p>'
    . '<h2>3. Deposit</h2><p>Open Wallet → Deposit, choose an administrator-enabled payment method, stay inside the displayed limits, pay only to the currently active account, and submit the exact reference or receipt.</p>'
    . '<h2>4. Withdraw</h2><p>Bind a bank, UPI or USDT destination that belongs to you. Enter an amount inside the displayed limits and confirm with your login password. Track pending, completed or rejected requests in Withdrawal History.</p>'
    . '<h2>5. Get help</h2><p>Use Support Center or Live Chat for deposit, withdrawal, bank-detail or account questions. Include the correct order or reference number; never send your password.</p>'
    . '<p><strong>Important:</strong> Check the rules and legal-age requirements that apply where you live. Never risk money you cannot afford to lose.</p>'
    . '</section>';
app_api_send(['playingGuide' => $guide]);
