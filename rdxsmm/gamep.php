<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: manage_support.php?category=game_problem');
exit;
