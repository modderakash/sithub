<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
app_api_user();
// AR-UPI is not exposed by the administrator-managed first-party payment list.
// Returning a successful empty result keeps older cached clients compatible.
app_api_send(null);
