<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
app_api_user();
// The active release uses first-party UPI/manual-deposit records instead of the
// retired external AR-UPI order protocol.
app_api_send(null);
