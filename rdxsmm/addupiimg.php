<?php
require_once __DIR__ . '/core/layout.php';
require_once __DIR__ . '/core/payment_image_manager.php';
admin_require_login();
admin_payment_image_page('images', 'images', 'UPI / QR Payment Images', 'Upload and activate the QR image shown by compatible UPI payment flows. Files are validated, randomly named and protected from script execution.');
