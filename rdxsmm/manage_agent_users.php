<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: agents_center.php');
exit;
