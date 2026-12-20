<?php
include("../serive/samparka.php");

// Log all POST data for debugging
file_put_contents("webhook_log.txt", json_encode($_POST) . PHP_EOL, FILE_APPEND);

// Capture FastZix POST data
$status = $_POST['status'] ?? '';
$order_id = $_POST['order_id'] ?? '';
$amount = $_POST['amount'] ?? 0;
$uid = $_POST['udf1'] ?? '';
$txn_time = $_POST['time'] ?? time();

// Only proceed if payment is successful
if ($status === 'SUCCESS') {
    // Check if this order is already recorded
    $check_query = "SELECT * FROM recharge WHERE orderid='$order_id' AND status='success'";
    $check_result = mysqli_query($conn, $check_query);
    if (!$check_result) {
        file_put_contents('sql_error_log.txt', "[CHECK_QUERY] " . mysqli_error($conn) . PHP_EOL, FILE_APPEND);
    }

    if (mysqli_num_rows($check_result) === 0) {
        // 1. Update user's balance
        $update_query = "UPDATE shonu_kaichila SET motta = motta + $amount WHERE balakedara = '$uid'";
        $update_result = mysqli_query($conn, $update_query);
        if (!$update_result) {
            file_put_contents('sql_error_log.txt', "[UPDATE_QUERY] " . mysqli_error($conn) . PHP_EOL, FILE_APPEND);
        }

        // 2. Insert into recharge table
        $insert_recharge = "INSERT INTO recharge (uid, orderid, amount, status, created_at)
                            VALUES ('$uid', '$order_id', '$amount', 'success', NOW())";
        $recharge_result = mysqli_query($conn, $insert_recharge);
        if (!$recharge_result) {
            file_put_contents('sql_error_log.txt', "[RECHARGE_INSERT] " . mysqli_error($conn) . PHP_EOL, FILE_APPEND);
        }

        // 3. Insert into thevani table for deposit history
        $mula = 'FZ UPI';
        $madari = 1005; // Source type
        $pavatiaidi = 2; // Deposit
        $sthiti = 1; // Success

        $insert_thevani = "INSERT INTO thevani (
    balakedara, motta, dharavahi, mula, payid, ullekha, duravani,
    dinankavannuracisi, madari, pavatiaidi, sthiti
) VALUES (
    '$uid', '$amount', '$order_id', '$mula', 0, 'Webhook Auto', 'N/A',
    NOW(), '$madari', '$pavatiaidi', '$sthiti'
)";

        $thevani_result = mysqli_query($conn, $insert_thevani);
        if (!$thevani_result) {
            file_put_contents('sql_error_log.txt', "[THEVANI_INSERT] " . mysqli_error($conn) . PHP_EOL, FILE_APPEND);
        }
    }
}

http_response_code(200); // Let FastZix know we received it
?>
