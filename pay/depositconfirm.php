<?php include ("../serive/samparka.php");?>
<?php 
    if(isset($_GET['amt'])){
    $amt = $_GET['amt'];
    } else{
        $amt = 0;
    }
    if(isset($_GET['refnum'])){
    $refnum = $_GET['refnum'];
    } else{
        $refnum = 0;
    }
    if(isset($_GET['srl'])){
    $srl = $_GET['srl'];
    } else{
        $srl = 0;
    }
?>
<?php 
    $res = [
        'code' => 405,
        'message' => 'Illegal access!',
    ];
    
    if (isset($_GET['userId']) && isset($_GET['token'])) {
        $userId = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['userId']));
        $userPhoto = '1';
        
        $numquery = "SELECT mobile, codechorkamukala
          FROM shonu_subjects
          WHERE id = ".$userId;
        $numresult = $conn->query($numquery);
        $numarr = mysqli_fetch_array($numresult);
        
        $userName = '91'.$numarr['mobile'];
        $nickName = $numarr['codechorkamukala'];
        
        $creaquery = "SELECT createdate
          FROM shonu_subjects
          WHERE id = ".$userId;
        $crearesult = $conn->query($creaquery);
        $creaarr = mysqli_fetch_array($crearesult);
        
        $knbdstr = '{"userId":'.$userId.',"userPhoto":"'.$userPhoto.'","userName":'.$userName.',"nickName":"'.$nickName.'","createdate":"'.$creaarr['createdate'].'"}';
        $shonusign = strtoupper(hash('sha256', $knbdstr));
        
        $token = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['token']));
        
        if($shonusign == $token){
?>
            <!DOCTYPE html>
            <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Payment Confirmation | Transaction Processing</title>
                    <link rel="preconnect" href="https://fonts.googleapis.com">
                    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
                    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                    <style>
                        :root {
                            --primary: #4361ee;
                            --primary-light: #eef2ff;
                            --success: #22c55e;
                            --warning: #f59e0b;
                            --danger: #ef4444;
                            --dark: #1e293b;
                            --light: #f8fafc;
                            --gray: #94a3b8;
                            --gray-dark: #64748b;
                        }
                        
                        * {
                            margin: 0;
                            padding: 0;
                            box-sizing: border-box;
                        }
                        
                        html, body {
                            height: 100%;
                            width: 100%;
                            font-family: 'Inter', sans-serif;
                            background-color: #f1f5f9;
                            color: var(--dark);
                            line-height: 1.6;
                        }
                        
                        .container {
                            min-height: 100vh;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            padding: 1rem;
                        }
                        
                        .payment-card {
                            background: white;
                            border-radius: 1rem;
                            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
                            overflow: hidden;
                            padding: 2rem;
                            text-align: center;
                            position: relative;
                            width: 100%;
                            max-width: 500px;
                        }
                        
                        .payment-header {
                            margin-bottom: 2rem;
                        }
                        
                        .payment-icon {
                            width: 80px;
                            height: 80px;
                            background-color: var(--primary-light);
                            border-radius: 50%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            margin: 0 auto 1.5rem;
                            transition: all 0.3s ease;
                        }
                        
                        .payment-icon i {
                            font-size: 2.5rem;
                            color: var(--primary);
                            transition: all 0.3s ease;
                        }
                        
                        .payment-title {
                            font-size: 1.5rem;
                            font-weight: 600;
                            margin-bottom: 0.5rem;
                        }
                        
                        .payment-subtitle {
                            color: var(--gray-dark);
                            font-size: 0.9rem;
                        }
                        
                        .payment-amount {
                            font-size: 2.5rem;
                            font-weight: 700;
                            margin: 1.5rem 0;
                            color: var(--primary);
                            position: relative;
                            display: inline-block;
                        }
                        
                        .payment-amount::before {
                            content: '₹';
                            font-size: 1.5rem;
                            position: relative;
                            top: -0.5rem;
                            margin-right: 0.25rem;
                        }
                        
                        .payment-details {
                            text-align: left;
                            margin: 2rem 0;
                            border-top: 1px solid #e2e8f0;
                            padding-top: 1.5rem;
                            font-size: 13px;
                        }
                        
                        .detail-item {
                            display: flex;
                            justify-content: space-between;
                            margin-bottom: 1rem;
                            word-break: break-all;
                        }
                        
                        .detail-label {
                            color: var(--gray-dark);
                            font-weight: 500;
                            flex: 0 0 120px;
                        }
                        
                        .detail-value {
                            font-weight: 600;
                            text-align: right;
                            flex: 1;
                            padding-left: 1rem;
                        }
                        
                        .payment-status {
                            background-color: var(--primary-light);
                            padding: 1.5rem;
                            border-radius: 0.75rem;
                            margin: 1.5rem 0;
                            text-align: center;
                        }
                        
                        .status-title {
                            font-weight: 600;
                            margin-bottom: 0.5rem;
                        }
                        
                        .status-description {
                            color: var(--gray-dark);
                            font-size: 0.9rem;
                        }
                        
                        .payment-timer {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            gap: 1rem;
                            margin: 1.5rem 0;
                        }
                        
                        .timer-segment {
                            background-color: var(--dark);
                            color: white;
                            padding: 0.75rem 1rem;
                            border-radius: 0.5rem;
                            min-width: 60px;
                            text-align: center;
                        }
                        
                        .timer-segment .timer-number {
                            font-size: 1.8rem;
                            font-weight: 700;
                            display: block;
                        }
                        
                        .timer-segment .timer-label {
                            font-size: 0.65rem;
                            text-transform: uppercase;
                            letter-spacing: 1px;
                            opacity: 0.7;
                            margin-top: 0.25rem;
                        }
                        
                        .timer-colon {
                            font-size: 2rem;
                            font-weight: 700;
                            color: var(--gray);
                        }
                        
                        .btn {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            padding: 0.75rem 1.5rem;
                            border-radius: 0.75rem;
                            font-weight: 600;
                            cursor: pointer;
                            transition: all 0.2s;
                            border: none;
                            width: 100%;
                            font-size: 1rem;
                        }
                        
                        .btn-primary {
                            background-color: var(--primary);
                            color: white;
                        }
                        
                        .btn-primary:hover {
                            background-color: #3a56d4;
                        }
                        
                        .btn-loading {
                            opacity: 0.8;
                            cursor: not-allowed;
                        }
                        
                        .btn-loading i {
                            animation: spin 1s linear infinite;
                            margin-right: 0.5rem;
                        }
                        
                        @keyframes spin {
                            from { transform: rotate(0deg); }
                            to { transform: rotate(360deg); }
                        }
                        
                        .progress-container {
                            width: 100%;
                            height: 6px;
                            background-color: #e2e8f0;
                            border-radius: 3px;
                            margin: 1.5rem 0;
                            overflow: hidden;
                        }
                        
                        .progress-bar {
                            height: 100%;
                            width: 100%;
                            background-color: var(--primary);
                            border-radius: 3px;
                            animation: progress 2s ease-in-out infinite;
                            background-image: linear-gradient(
                                45deg,
                                rgba(255, 255, 255, 0.15) 25%,
                                transparent 25%,
                                transparent 50%,
                                rgba(255, 255, 255, 0.15) 50%,
                                rgba(255, 255, 255, 0.15) 75%,
                                transparent 75%,
                                transparent
                            );
                            background-size: 1rem 1rem;
                            transition: width 0.5s ease;
                        }
                        
                        .progress-bar.warning {
                            background-color: var(--warning);
                        }
                        
                        .progress-bar.success {
                            background-color: var(--success);
                            animation: none;
                        }
                        
                        .progress-bar.danger {
                            background-color: var(--danger);
                            animation: none;
                        }
                        
                        @keyframes progress {
                            0% { background-position: 1rem 0; }
                            100% { background-position: 0 0; }
                        }

                        /* Toast styles */
                        .toast {
                            position: fixed;
                            bottom: 20px;
                            left: 50%;
                            transform: translateX(-50%);
                            background-color: white;
                            color: var(--dark);
                            padding: 1rem 1.5rem;
                            border-radius: 0.5rem;
                            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
                            display: flex;
                            align-items: center;
                            gap: 1rem;
                            z-index: 1000;
                            opacity: 0;
                            transition: all 0.3s ease;
                            max-width: 90%;
                            width: max-content;
                        }
                        
                        .toast.show {
                            opacity: 1;
                            bottom: 30px;
                        }
                        
                        .toast-success {
                            border-left: 4px solid var(--success);
                        }
                        
                        .toast-error {
                            border-left: 4px solid var(--danger);
                        }
                        
                        .toast-warning {
                            border-left: 4px solid var(--warning);
                        }
                        
                        .toast-icon {
                            font-size: 1.5rem;
                        }
                        
                        .toast-success .toast-icon {
                            color: var(--success);
                        }
                        
                        .toast-error .toast-icon {
                            color: var(--danger);
                        }
                        
                        .toast-warning .toast-icon {
                            color: var(--warning);
                        }
                        
                        .toast-message {
                            font-weight: 500;
                        }

                        /* Timer warning state */
                        .timer-warning .timer-segment {
                            background-color: var(--warning);
                        }

                        /* Timer expired state */
                        .timer-expired .timer-segment {
                            background-color: var(--danger);
                        }
                        
                        @media (max-width: 480px) {
                            .payment-card {
                                padding: 1.5rem;
                            }
                            
                            .payment-amount {
                                font-size: 2rem;
                            }
                            
                            .timer-segment .timer-number {
                                font-size: 1.5rem;
                            }
                            
                            .detail-item {
                                flex-direction: column;
                                align-items: flex-start;
                                gap: 0.25rem;
                            }
                            
                            .detail-value {
                                text-align: left;
                                padding-left: 0;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="payment-card">
                            <div class="payment-header">
                                <div class="payment-icon" id="paymentIcon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <h1 class="payment-title" id="paymentTitle">Payment In Review</h1>
                                <p class="payment-subtitle" id="paymentSubtitle">We're verifying your transaction</p>
                            </div>
                            
                            <div class="payment-amount"><?php echo $amt; ?></div>
                            
                            <div class="progress-container">
                                <div class="progress-bar" id="progressBar"></div>
                            </div>
                            
                            <div class="payment-timer" id="timerContainer">
                                <div class="timer-segment">
                                    <span class="timer-number" id="timerMinutes">05</span>
                                    <span class="timer-label">Minutes</span>
                                </div>
                                <div class="timer-colon">:</div>
                                <div class="timer-segment">
                                    <span class="timer-number" id="timerSeconds">00</span>
                                    <span class="timer-label">Seconds</span>
                                </div>
                            </div>
                            
                            <div class="payment-details">
                                <div class="detail-item">
                                    <span class="detail-label">UTR / Ref No</span>
                                    <span class="detail-value"><?php echo $refnum; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Transaction No</span>
                                    <span class="detail-value"><?php echo $srl; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">User ID</span>
                                    <span class="detail-value"><?php echo $userId; ?></span>
                                </div>
                            </div>
                            
                            <div class="payment-status" id="paymentStatus">
                                <h3 class="status-title" id="statusTitle">Transaction in Progress</h3>
                                <p class="status-description" id="statusDescription">Your transfer is being confirmed. This usually takes less than 5 minutes.</p>
                            </div>
                            
                            <button class="btn btn-primary btn-loading" id="actionBtn">
                                <i class="fas fa-spinner"></i> Confirming Payment
                            </button>
                        </div>
                    </div>

                    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
                    <script>
                        var base_url = '';
                        var order_no = "ApOGapJbJkm6";
                        var refNo = "<?php echo $refnum; ?>";
                        
                        var userId = "<?php echo $userId; ?>";
                        var token = "<?php echo $token; ?>";

                        // Timer variables - 5 minutes (300 seconds)
                        var totalSeconds = 300;
                        var timerInterval = null;
                        var isTimerExpired = false;

                        function updateTimerDisplay(minutes, seconds) {
                            document.getElementById("timerMinutes").textContent = String(minutes).padStart(2, '0');
                            document.getElementById("timerSeconds").textContent = String(seconds).padStart(2, '0');
                        }

                        function startTimer() {
                            var remaining = totalSeconds;
                            
                            timerInterval = setInterval(function() {
                                remaining--;
                                
                                if (remaining < 0) {
                                    clearInterval(timerInterval);
                                    handleTimerExpired();
                                    return;
                                }
                                
                                var minutes = Math.floor(remaining / 60);
                                var seconds = remaining % 60;
                                
                                updateTimerDisplay(minutes, seconds);
                                
                                // Add warning class when less than 1 minute remaining
                                if (remaining <= 60 && remaining > 0) {
                                    document.getElementById('timerContainer').classList.add('timer-warning');
                                }
                                
                                // Update progress bar
                                var progressPercent = ((totalSeconds - remaining) / totalSeconds) * 100;
                                document.getElementById('progressBar').style.width = progressPercent + '%';
                                
                            }, 1000);
                        }

                        function handleTimerExpired() {
                            isTimerExpired = true;
                            updateTimerDisplay(0, 0);
                            
                            // Update UI for expired state
                            document.getElementById('timerContainer').classList.remove('timer-warning');
                            document.getElementById('timerContainer').classList.add('timer-expired');
                            
                            document.getElementById('paymentIcon').innerHTML = '<i class="fas fa-exclamation-circle"></i>';
                            document.getElementById('paymentIcon').style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                            document.getElementById('paymentIcon').querySelector('i').style.color = 'var(--danger)';
                            
                            document.getElementById('paymentTitle').textContent = 'Payment Verification Timeout';
                            document.getElementById('paymentSubtitle').textContent = 'Please verify your transaction manually';
                            
                            document.getElementById('statusTitle').textContent = 'Verification Required';
                            document.getElementById('statusDescription').textContent = 'Your payment verification has timed out. Please check your transaction status or contact support.';
                            
                            document.getElementById('progressBar').style.width = '100%';
                            document.getElementById('progressBar').classList.add('danger');
                            
                            document.getElementById('actionBtn').innerHTML = '<i class="fas fa-info-circle"></i> Check Status';
                            document.getElementById('actionBtn').classList.remove('btn-loading');
                            document.getElementById('actionBtn').onclick = function() {
                                window.location.href = 'rechargerecord.php';
                            };
                            
                            showWarning("Payment verification timed out. Please check your transaction status.");
                        }

                        function checkPaymentStatus() {
                            $.post(base_url + "checksuccesspay?refnum=" + refNo + "&userId=" + userId + "&token=" + token, function(e) {
                                console.log(e);
                                if (e == 1) {
                                    clearInterval(timerInterval);
                                    showSuccess("Recharge Successful! Your account has been credited.");
                                    setTimeout(function() {
                                        window.location.href = base_url + "/#/wallet/RechargeHistory";              
                                    }, 2000);
                                }
                                if (e == 2) {
                                    clearInterval(timerInterval);
                                    showError("Recharge Failed. Please try again or contact support.");
                                    setTimeout(function() {
                                        window.location.href = base_url + "/#/wallet/RechargeHistory";
                                    }, 2000);
                                }
                            });
                        }

                        function showSuccess(message) {
                            document.getElementById('paymentIcon').innerHTML = '<i class="fas fa-check-circle"></i>';
                            document.getElementById('paymentIcon').style.backgroundColor = 'rgba(34, 197, 94, 0.1)';
                            document.getElementById('paymentIcon').querySelector('i').style.color = 'var(--success)';
                            
                            document.getElementById('paymentTitle').textContent = 'Payment Confirmed';
                            document.getElementById('paymentSubtitle').textContent = 'Your transaction was successful';
                            
                            document.getElementById('statusTitle').textContent = 'Transaction Completed';
                            document.getElementById('statusDescription').textContent = 'Your account has been credited successfully';
                            
                            document.getElementById('actionBtn').innerHTML = '<i class="fas fa-check"></i> Payment Verified';
                            document.getElementById('actionBtn').classList.remove('btn-loading');
                            
                            document.getElementById('progressBar').style.width = '100%';
                            document.getElementById('progressBar').classList.add('success');
                            
                            document.getElementById('timerContainer').style.display = 'none';
                            
                            showToast('success', message);
                        }
                        
                        function showError(message) {
                            document.getElementById('paymentIcon').innerHTML = '<i class="fas fa-times-circle"></i>';
                            document.getElementById('paymentIcon').style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                            document.getElementById('paymentIcon').querySelector('i').style.color = 'var(--danger)';
                            
                            document.getElementById('paymentTitle').textContent = 'Payment Failed';
                            document.getElementById('paymentSubtitle').textContent = 'Transaction could not be completed';
                            
                            document.getElementById('statusTitle').textContent = 'Transaction Failed';
                            document.getElementById('statusDescription').textContent = 'Please try again or contact support';
                            
                            document.getElementById('actionBtn').innerHTML = '<i class="fas fa-redo"></i> Try Again';
                            document.getElementById('actionBtn').classList.remove('btn-loading');
                            
                            document.getElementById('progressBar').style.width = '100%';
                            document.getElementById('progressBar').classList.add('danger');
                            
                            showToast('error', message);
                        }
                        
                        function showWarning(message) {
                            document.getElementById('paymentIcon').innerHTML = '<i class="fas fa-exclamation-circle"></i>';
                            document.getElementById('paymentIcon').style.backgroundColor = 'rgba(245, 158, 11, 0.1)';
                            document.getElementById('paymentIcon').querySelector('i').style.color = 'var(--warning)';
                            
                            document.getElementById('paymentTitle').textContent = 'Verification Needed';
                            document.getElementById('paymentSubtitle').textContent = 'Please check transaction details';
                            
                            document.getElementById('statusTitle').textContent = 'Attention Required';
                            document.getElementById('statusDescription').textContent = message;
                            
                            document.getElementById('actionBtn').innerHTML = '<i class="fas fa-info-circle"></i> Check Details';
                            document.getElementById('actionBtn').classList.remove('btn-loading');
                            
                            document.getElementById('progressBar').style.width = '100%';
                            document.getElementById('progressBar').classList.add('warning');
                            
                            showToast('warning', message);
                        }
                        
                        function showToast(type, message) {
                            const toast = document.createElement('div');
                            toast.className = `toast toast-${type}`;
                            toast.innerHTML = `
                                <div class="toast-icon">
                                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'exclamation-circle'}"></i>
                                </div>
                                <div class="toast-message">${message}</div>
                            `;
                            
                            document.body.appendChild(toast);
                            
                            setTimeout(() => {
                                toast.classList.add('show');
                            }, 100);
                            
                            setTimeout(() => {
                                toast.classList.remove('show');
                                setTimeout(() => {
                                    document.body.removeChild(toast);
                                }, 300);
                            }, 5000);
                        }

                        // Initialize everything when page loads
                        $(function() {
                            startTimer();
                            // Start checking payment status
                            const statusCheckInterval = setInterval(checkPaymentStatus, 3000);
                            
                            // Clear interval if timer expires
                            const originalHandleTimerExpired = handleTimerExpired;
                            handleTimerExpired = function() {
                                clearInterval(statusCheckInterval);
                                originalHandleTimerExpired.call(this);
                            };
                        });
                    </script>
                </body>
            </html>
<?php
        }
        else{
            $res['code'] = 10000;
            $res['success'] = 'false';
            $res['message'] = 'Sorry, The system is busy, please try again later!';
            
            header('Content-Type: text/html; charset=utf-8');
            http_response_code(200);
            echo json_encode($res);
        }
    }
    else{
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(200);
        echo json_encode($res);    
    }
?>