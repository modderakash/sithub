<?php
require_once __DIR__ . '/_app_api.php';

app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
$user = app_api_user();
// The bundled client calls this after asking a third-party game provider to
// recover its balance. There is no separate local third-party wallet to mutate.
app_audit('user#' . (int)$user['id'], 'third_party_balance_recovery_checked', 'user', (string)(int)$user['id']);
app_api_send(null);
