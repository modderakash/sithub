<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
foreach (['webSite', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);

// Self Customer Support - Telegram link
// '?' at end is required: JS appends &language=xx automatically.
// Without '?': t.me/Mk_Rj_29&language=en  → invalid path → telegram.org opens
// With '?':    t.me/Mk_Rj_29?&language=en → correct path → profile opens directly
$chatUrl = 'https://t.me/Yaarwin08support/?text=HELLO_SIR';
app_api_send($chatUrl);
