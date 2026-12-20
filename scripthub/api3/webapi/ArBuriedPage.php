<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
// Compatibility endpoint for the bundled client's page telemetry. No personal
// payload is retained by this first-party build.
app_api_send(true);
