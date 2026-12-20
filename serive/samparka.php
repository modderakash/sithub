<?php
$dbConfig = require dirname(__DIR__) . '/config/database.php';
$conn = mysqli_connect((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['password'], (string)$dbConfig['database'], (int)$dbConfig['port']);
if (!$conn) {
    error_log('[database] Service connection failed: ' . mysqli_connect_error());
    http_response_code(503);
    exit('Service temporarily unavailable');
}
mysqli_set_charset($conn, (string)$dbConfig['charset']);
date_default_timezone_set('Asia/Kolkata');
?>
