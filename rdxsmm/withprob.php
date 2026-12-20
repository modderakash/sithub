<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: manage_support.php?category=withdrawal_problem');
exit;
