<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
app_api_require_signature($body);
app_api_user();
$pageNo = max(1, (int)($body['pageNo'] ?? 1));
app_api_send(['list'=>[], 'pageNo'=>$pageNo, 'pageSize'=>max(1, (int)($body['pageSize'] ?? 20)), 'totalCount'=>0, 'totalPage'=>0]);
