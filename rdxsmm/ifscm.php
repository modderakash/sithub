<?php
require_once __DIR__ . '/core/bootstrap.php';
admin_require_login();
header('Location: bank_accounts.php?category=ifsc_modification');
exit;
