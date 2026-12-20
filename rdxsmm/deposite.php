<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: manage_support.php?category=deposit_not_received');
exit;
