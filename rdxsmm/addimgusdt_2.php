<?php
require_once __DIR__ . '/core/layout.php';
require_once __DIR__ . '/core/payment_image_manager.php';
admin_require_login();
admin_payment_image_page('images_usdt', 'images_usdt', 'USDT Payment Images', 'Upload and activate the TRC20 payment QR shown on the USDT checkout page. Files are validated, randomly named and protected from script execution.');
