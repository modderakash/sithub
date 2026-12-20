<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: bank_accounts.php?category=change_bank_name');
exit;
