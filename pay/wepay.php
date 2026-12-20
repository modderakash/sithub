<?php include ("../serive/samparka.php");?>
<?php
if(isset($_GET['amount'])){
    $ramt = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['amount']));
} else {
    $ramt = 0;
}

// Format amount to 2 decimal places
$dot_pos = strpos($ramt, '.');
if ($dot_pos === false) {
    $ramt = $ramt . '.00';
} else {
    $after_dot = substr($ramt, $dot_pos + 1);
    $after_dot_length = strlen($after_dot);
    if ($after_dot_length > 2) {
        $after_dot = substr($after_dot, 0, 2);
        $ramt = substr($ramt, 0, $dot_pos + 1) . $after_dot;
    } elseif ($after_dot_length < 2) {
        $zeros_to_add = 2 - $after_dot_length;
        $ramt = $ramt . str_repeat('0', $zeros_to_add);
    }
}

$date = date("Ymd");
$time = time();
$serial = 'P' . $date . $time . rand(1000,9999);
$tyid = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['tyid']));
$uid = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['uid']));
$sign = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['sign']));
$urlInfo = htmlspecialchars(mysqli_real_escape_string($conn, $_GET['urlInfo']));

// Get random UPI and QR code from database
$s_upi = "SELECT maulya FROM deyya WHERE sthiti='1' ORDER BY RAND() LIMIT 1";
$r_upi = mysqli_query($conn, $s_upi);
$f_upi = mysqli_fetch_array($r_upi);
$upi_id = $f_upi['maulya'];
// Generate QR code with current UPI ID in JPG format
$qrData = "upi://pay?pa=" . $upi_id . "&pn=Recipient&am=" . $ramt . "&cu=INR";
$qr_code_image = "https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=" . urlencode($qrData);

// Generate UPI payment links
$phonepe_link = "phonepe://pay?pa=".$upi_id."&pn=Merchant&am=".$ramt."&cu=INR";
$paytm_link = "paytmmp://pay?pa=".$upi_id."&pn=Merchant&am=".$ramt."&cu=INR";
$gpay_link = "gpay://upi/pay?pa=".$upi_id."&pn=Merchant&am=".$ramt."&cu=INR";
?>

<?php
$res = [
    'code' => 405,
    'message' => 'Illegal access!',
];

if (isset($_GET['tyid']) && isset($_GET['amount']) && isset($_GET['uid']) && isset($_GET['sign']) && isset($_GET['urlInfo'])) {
    $userId = $uid;
    $userPhoto = '1';
    $numquery = "SELECT mobile, codechorkamukala FROM shonu_subjects WHERE id = ".$userId;
    $numresult = $conn->query($numquery);
    $numarr = mysqli_fetch_array($numresult);
    $userName = '91'.$numarr['mobile'];
    $nickName = $numarr['codechorkamukala'];
    
    $creaquery = "SELECT createdate FROM shonu_subjects WHERE id = ".$userId;
    $crearesult = $conn->query($creaquery);
    $creaarr = mysqli_fetch_array($crearesult);
    
    $knbdstr = '{"userId":'.$userId.',"userPhoto":"'.$userPhoto.'","userName":'.$userName.',"nickName":"'.$nickName.'","createdate":"'.$creaarr['createdate'].'"}';
    $shonusign = strtoupper(hash('sha256', $knbdstr));
    
    $urlarr = explode(",", $urlInfo);
    $theirurl = $urlarr[0];
    $myurl = 'https://kubermantri.com/';
    
    if( $myurl){
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#7a44bb">
    <title>Secure UPI Payment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="assets/js/wepay/jquery-2.2.4.min.js"></script>
    <script src="assets/js/wepay/clipboard.min.js"></script>
    <script src="assets/js/wepay/layer.js"></script>
    <link rel="stylesheet" href="assets/css/wepay/layer.css">
    <style>
        :root {
            --primary-purple: #7a44bb;
            --primary-dark: #5f34a0;
            --primary-light: #9b6fd4;
            --bg-color: #f5f5f5;
            --card-bg: #ffffff;
            --text-dark: #1a1a1a;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.12);
            --shadow-lg: 0 8px 24px rgba(0,0,0,0.15);
            --radius: 12px;
            --radius-sm: 8px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-dark);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 0;
            margin: 0;
        }

        .payment-container {
            width: 100%;
            max-width: 450px;
            background: var(--bg-color);
            padding-bottom: 30px;
            min-height: 100vh;
            position: relative;
            display: none;
        }

        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #ffffff;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            transition: opacity 0.5s ease;
        }

        .loading-overlay.hidden {
            opacity: 0;
            pointer-events: none;
        }

        .secure-anim-box {
            position: relative;
            width: 90px;
            height: 90px;
            margin-bottom: 25px;
        }

        .secure-circle {
            width: 100%;
            height: 100%;
            border: 4px solid #f0e8f8;
            border-top: 4px solid var(--primary-purple);
            border-radius: 50%;
            animation: spinArc 1s linear infinite;
        }

        .secure-shield-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 2rem;
            color: var(--primary-purple);
            animation: lockPulse 1.5s infinite ease-in-out;
        }

        @keyframes spinArc {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes lockPulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.9; }
            50% { transform: translate(-50%, -50%) scale(1.15); opacity: 1; }
        }

        .loading-title {
            color: #1a1a1a;
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 8px;
            text-align: center;
            padding: 0 15px;
        }

        .loading-subtext {
            color: #888888;
            font-size: 0.9rem;
            text-align: center;
            padding: 0 15px;
        }

        .loading-progress {
            width: 200px;
            height: 4px;
            background: #f0e8f8;
            border-radius: 4px;
            margin-top: 20px;
            overflow: hidden;
        }

        .loading-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-purple), var(--primary-light));
            border-radius: 4px;
            width: 0%;
            animation: progressLoad 2.5s ease-in-out forwards;
        }

        @keyframes progressLoad {
            0% { width: 0%; }
            100% { width: 100%; }
        }

        /* Header */
        .header-band {
            background: linear-gradient(135deg, var(--primary-purple), var(--primary-dark));
            padding: 16px 20px;
            color: #ffffff;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .header-band i {
            font-size: 1.2rem;
        }

        /* Amount Section */
        .amount-section {
            text-align: center;
            padding: 24px 20px;
            background: var(--card-bg);
            margin: 16px 16px 0;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
        }

        .amount-label {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .amount-val {
            font-size: 2.4rem;
            font-weight: 700;
            color: var(--primary-purple);
            margin-bottom: 8px;
        }

        .amount-val .currency-symbol {
            font-size: 1.8rem;
            margin-right: 2px;
        }

        .timer-display {
            color: #d32f2f;
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .timer-display i {
            font-size: 0.9rem;
        }

        .qr-wrapper {
            display: flex;
            justify-content: center;
            margin: 8px 0;
        }

        .qr-box {
            padding: 10px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            background: #ffffff;
            box-shadow: var(--shadow-sm);
            transition: transform 0.3s ease;
        }

        .qr-box:hover {
            transform: scale(1.02);
        }

        .qr-box img {
            display: block;
            width: 160px;
            height: 160px;
        }

        .instruction-text {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-top: 10px;
            font-weight: 500;
        }

        /* Apps Section */
        .apps-headline {
            padding: 20px 20px 12px 20px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .apps-headline i {
            color: var(--primary-purple);
        }

        .payment-apps {
            padding: 0 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .app-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--card-bg);
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
        }

        .app-row:hover {
            border-color: var(--primary-purple);
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .app-row:active {
            transform: scale(0.98);
        }

        .app-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .app-icon {
            width: 32px;
            height: 32px;
            object-fit: contain;
            border-radius: 8px;
        }

        .app-name {
            font-weight: 500;
            font-size: 0.95rem;
            color: var(--text-dark);
        }

        .hand-icon {
            color: var(--primary-purple);
            font-size: 1.1rem;
            opacity: 0.6;
            transition: opacity 0.2s ease;
        }

        .app-row:hover .hand-icon {
            opacity: 1;
        }

        /* Manual Transfer Section */
        .manual-transfer-section {
            margin: 16px;
            padding: 20px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--card-bg);
            box-shadow: var(--shadow-sm);
        }

        .manual-title {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .manual-title i {
            color: var(--primary-purple);
        }

        .step-txt {
            font-size: 0.85rem;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-weight: 500;
        }

        .step-txt .step-num {
            display: inline-block;
            width: 22px;
            height: 22px;
            background: var(--primary-purple);
            color: #fff;
            border-radius: 50%;
            text-align: center;
            line-height: 22px;
            font-size: 0.75rem;
            margin-right: 6px;
        }

        .upi-copy-container {
            display: flex;
            background: #f8f7fa;
            border-radius: var(--radius-sm);
            overflow: hidden;
            border: 2px solid var(--border-color);
            margin-bottom: 16px;
            transition: border-color 0.2s ease;
        }

        .upi-copy-container:focus-within {
            border-color: var(--primary-purple);
        }

        .upi-id-field {
            flex: 1;
            padding: 12px 14px;
            font-size: 0.9rem;
            color: var(--primary-purple);
            background: transparent;
            border: none;
            outline: none;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .copy-btn {
            background: var(--primary-purple);
            color: #fff;
            border: none;
            padding: 0 20px;
            font-size: 0.85rem;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s ease;
            white-space: nowrap;
        }

        .copy-btn:hover {
            background: var(--primary-dark);
        }

        .copy-btn:active {
            transform: scale(0.95);
        }

        .utr-input-wrapper {
            margin-bottom: 16px;
        }

        .utr-field {
            width: 100%;
            background: #f8f7fa;
            border: 2px solid var(--border-color);
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            color: var(--text-dark);
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s ease;
            font-weight: 500;
            letter-spacing: 1px;
        }

        .utr-field:focus {
            border-color: var(--primary-purple);
        }

        .utr-field::placeholder {
            color: #aaa;
            font-weight: 400;
            letter-spacing: 0px;
        }

        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-purple), var(--primary-dark));
            color: #fff;
            border: none;
            padding: 14px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .submit-btn:active {
            transform: scale(0.98);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .submit-btn i {
            font-size: 1.1rem;
        }

        .footer-note {
            text-align: center;
            font-weight: 500;
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 16px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .footer-note i {
            color: var(--primary-purple);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .qr-box img {
                width: 140px;
                height: 140px;
            }
            
            .amount-val {
                font-size: 2rem;
            }
            
            .header-band {
                font-size: 1rem;
                padding: 14px 16px;
            }
        }

        @media (min-width: 481px) {
            body {
                padding: 20px;
                background: #e8e4f0;
            }
            
            .payment-container {
                border-radius: var(--radius);
                box-shadow: var(--shadow-lg);
                min-height: auto;
                overflow: hidden;
            }
            
            .header-band {
                border-radius: var(--radius) var(--radius) 0 0;
                position: relative;
            }
        }

        /* Layer toast customization */
        .layui-layer-msg {
            min-width: auto !important;
            max-width: 300px !important;
            padding: 12px 20px !important;
            border-radius: var(--radius-sm) !important;
            font-size: 0.9rem !important;
            box-shadow: var(--shadow-lg) !important;
            background: var(--text-dark) !important;
            color: white !important;
            position: fixed !important;
            bottom: 100px !important;
            top: auto !important;
            left: 50% !important;
            transform: translateX(-50%) !important;
        }

        .layui-layer-msg .layui-layer-content {
            padding: 0 !important;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>
<body>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="secure-anim-box">
            <div class="secure-circle"></div>
            <i class="fa-solid fa-lock secure-shield-center"></i>
        </div>
        <div class="loading-title" id="loadingTitle">Creating Secure UPI Payment Link</div>
        <div class="loading-subtext" id="loadingSubtext">Please wait while configuration setups finalize...</div>
        <div class="loading-progress">
            <div class="loading-progress-bar"></div>
        </div>
    </div>

    <!-- Main Payment Container -->
    <div class="payment-container" id="mainPaymentCard">
        <!-- Header -->
        <div class="header-band">
            <i class="fa-solid fa-shield-halved"></i> Secure Payment
        </div>

        <!-- Amount & QR Section -->
        <div class="amount-section">
            <div class="amount-label">Amount Payable</div>
            <div class="amount-val">
                <span class="currency-symbol">₹</span><?php echo $ramt; ?>
            </div>
            <div class="timer-display">
                <i class="fa-regular fa-clock"></i>
                <span id="timer">04:36</span>
            </div>
            
            <div class="qr-wrapper">
                <div class="qr-box">
                    <img src="<?php echo $qr_code_image; ?>" alt="UPI QR Code" id="qrCodeImg">
                </div>
            </div>
            <div class="instruction-text">
                <i class="fa-regular fa-circle-check" style="color: var(--primary-purple);"></i>
                Scan QR code with any UPI app
            </div>
        </div>

        <!-- Payment Apps -->
        <div class="apps-headline">
            <i class="fa-solid fa-mobile-screen-button"></i>
            Pay with your favorite UPI app
        </div>
        <div class="payment-apps">
            <div class="app-row" id="paytmBtn">
                <div class="app-info">
                    <img src="https://img.icons8.com/color/48/paytm.png" class="app-icon" alt="Paytm">
                    <span class="app-name">Paytm</span>
                </div>
                <i class="fa-solid fa-chevron-right hand-icon"></i>
            </div>
            <div class="app-row" id="phonepeBtn">
                <div class="app-info">
                    <img src="https://files.catbox.moe/e3h9dr.png" class="app-icon" alt="PhonePe">
                    <span class="app-name">PhonePe</span>
                </div>
                <i class="fa-solid fa-chevron-right hand-icon"></i>
            </div>
            <div class="app-row" id="gpayBtn">
                <div class="app-info">
                    <img src="https://img.icons8.com/color/48/google-pay.png" class="app-icon" alt="Google Pay">
                    <span class="app-name">Google Pay</span>
                </div>
                <i class="fa-solid fa-chevron-right hand-icon"></i>
            </div>
        </div>

        <!-- Manual Transfer -->
        <div class="manual-transfer-section">
            <div class="manual-title">
                <i class="fa-regular fa-pen-to-square"></i>
                Manual Transfer
            </div>
            
            <div class="step-txt">
                <span class="step-num">1</span> Copy the UPI ID below
            </div>
            <div class="upi-copy-container">
                <input type="text" class="upi-id-field" id="upiId" value="<?php echo $upi_id; ?>" readonly>
                <button class="copy-btn" id="copyUpiBtn"><i class="fa-regular fa-copy"></i> Copy</button>
            </div>

            <div class="step-txt">
                <span class="step-num">2</span> Enter 12-digit UTR number after payment
            </div>
            <div class="utr-input-wrapper">
                <input type="text" class="utr-field" id="utrNumber" placeholder="Enter 12-digit UTR number" maxlength="12" inputmode="numeric" pattern="[0-9]*">
            </div>

            <button class="submit-btn" id="submitBtn">
                <i class="fa-regular fa-paper-plane"></i>
                Submit & Verify Payment
            </button>
        </div>

        <div class="footer-note">
            <i class="fa-solid fa-lock"></i>
            Don't worry. Your money is safe!
        </div>
    </div>

    <script>
        // ============================================
        // LOADING ANIMATION - Hide overlay after 2.5s
        // ============================================
        window.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const loading = document.getElementById('loadingOverlay');
                const mainContent = document.getElementById('mainPaymentCard');
                
                loading.classList.add('hidden');
                setTimeout(function() {
                    loading.style.display = 'none';
                }, 500);
                mainContent.style.display = 'block';
                
                // Start timer after content shows
                startTimer();
            }, 2500);
        });

        // ============================================
        // COUNTDOWN TIMER (4:36 = 276 seconds)
        // ============================================
        let time = 276;
        const timerElement = document.getElementById('timer');
        let timerInterval;

        function startTimer() {
            timerInterval = setInterval(function() {
                if(time <= 0) {
                    clearInterval(timerInterval);
                    timerElement.innerText = '00:00';
                    layer.msg("Time expired! Generating new payment link...", {icon: 5, time: 2000});
                    refreshPaymentDetails();
                    return;
                }
                time--;
                let minutes = Math.floor(time / 60);
                let seconds = time % 60;
                timerElement.innerText = minutes.toString().padStart(2, '0') + ':' + seconds.toString().padStart(2, '0');
            }, 1000);
        }

        // ============================================
        // REFRESH PAYMENT DETAILS (when timer expires)
        // ============================================
        function refreshPaymentDetails() {
            layer.msg("Refreshing payment details...", {icon: 16, time: 1500});
            
            $.ajax({
                url: window.location.href,
                type: 'GET',
                data: {
                    refresh: true,
                    amount: '<?php echo $ramt; ?>',
                    tyid: '<?php echo $tyid; ?>',
                    uid: '<?php echo $uid; ?>',
                    sign: '<?php echo $sign; ?>',
                    urlInfo: '<?php echo $urlInfo; ?>'
                },
                success: function(response) {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(response, 'text/html');
                    
                    const newUpiId = doc.querySelector('.upi-id-field')?.value;
                    const newQrCode = doc.querySelector('#qrCodeImg')?.src;
                    
                    if(newUpiId) {
                        document.getElementById('upiId').value = newUpiId;
                    }
                    if(newQrCode) {
                        document.getElementById('qrCodeImg').src = newQrCode;
                    }
                    
                    // Reset timer
                    time = 276;
                    startTimer();
                    layer.msg("Payment details updated successfully", {icon: 1, time: 1500});
                },
                error: function() {
                    layer.msg("Failed to refresh. Please reload the page.", {icon: 5, time: 2000});
                }
            });
        }

        // ============================================
        // COPY UPI ID
        // ============================================
        document.getElementById('copyUpiBtn').addEventListener('click', function() {
            const upiField = document.getElementById('upiId');
            upiField.select();
            upiField.setSelectionRange(0, 99999);
            
            try {
                document.execCommand('copy');
                layer.msg("UPI ID copied to clipboard!", {icon: 1, time: 1500});
            } catch(err) {
                layer.msg("Failed to copy. Please copy manually.", {icon: 5, time: 1500});
            }
        });

        // ============================================
        // OPEN UPI APPS
        // ============================================
        document.getElementById('paytmBtn').addEventListener('click', function() {
            layer.msg("Opening Paytm...", {time: 1000});
            setTimeout(function() {
                window.location.href = "<?php echo $paytm_link; ?>";
            }, 800);
        });

        document.getElementById('phonepeBtn').addEventListener('click', function() {
            layer.msg("Opening PhonePe...", {time: 1000});
            setTimeout(function() {
                window.location.href = "<?php echo $phonepe_link; ?>";
            }, 800);
        });

        document.getElementById('gpayBtn').addEventListener('click', function() {
            layer.msg("Opening Google Pay...", {time: 1000});
            setTimeout(function() {
                window.location.href = "<?php echo $gpay_link; ?>";
            }, 800);
        });

        // ============================================
        // AUTO-SUBMIT ON 12 DIGITS
        // ============================================
        document.getElementById('utrNumber').addEventListener('input', function() {
            // Allow only numbers
            this.value = this.value.replace(/[^0-9]/g, '');
            
            if (this.value.length === 12) {
                document.getElementById('submitBtn').click();
            }
        });

        // ============================================
        // SUBMIT PAYMENT (with loading overlay)
        // ============================================
        document.getElementById('submitBtn').addEventListener('click', function() {
            const utr = document.getElementById('utrNumber').value.trim();
            const btn = this;
            const loading = document.getElementById('loadingOverlay');
            const titleText = document.getElementById('loadingTitle');
            const subText = document.getElementById('loadingSubtext');

            // Validate UTR
            if(utr.length !== 12 || !/^\d{12}$/.test(utr)) {
                layer.msg("Please enter a valid 12-digit UTR number", {icon: 5, time: 2000});
                return;
            }

            // Show loading overlay
            titleText.innerText = "Verifying UTR Reference...";
            subText.innerText = "Please wait while we verify your payment...";
            loading.classList.remove('hidden');
            loading.style.display = 'flex';
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Verifying...';

            // Prepare data
            const formData = new FormData();
            formData.append('amt', '<?php echo $ramt; ?>');
            formData.append('refnum', utr);
            formData.append('srl', '<?php echo $serial; ?>');
            formData.append('source', 'wepay');
            formData.append('upi', '<?php echo $upi_id; ?>');
            formData.append('userId', '<?php echo $userId; ?>');
            formData.append('token', '<?php echo $shonusign; ?>');

            // AJAX request
            $.ajax({
                type: "POST",
                url: "adddeposit.php",
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'text',
                success: function(response) {
                    var arr = response.split('~');
                    if (arr[0] == 1) {
                        // Success - redirect to confirmation
                        layer.msg("Payment verified! Redirecting...", {icon: 1, time: 1500});
                        setTimeout(function() {
                            window.location.href = 'depositconfirm.php?amt=<?php echo $ramt; ?>&refnum=' + utr + '&srl=<?php echo $serial; ?>&userId=<?php echo $userId; ?>&token=<?php echo $shonusign; ?>';
                        }, 1500);
                    } else if(arr[0] == 0) {
                        layer.msg("Payment verification failed. Please try again.", {icon: 5, time: 2000});
                        resetButton();
                    } else if(arr[0] == 2) {
                        layer.msg("This UTR has already been used!", {icon: 5, time: 2000});
                        resetButton();
                    } else if(arr[0] == 3) {
                        layer.msg("Please wait 1 minute before retrying.", {icon: 5, time: 2000});
                        resetButton();
                    } else if(arr[0] == 4) {
                        layer.msg("Account suspended. Contact support.", {icon: 5, time: 3000});
                        resetButton();
                    } else {
                        layer.msg("Something went wrong. Please try again.", {icon: 5, time: 2000});
                        resetButton();
                    }
                },
                error: function() {
                    layer.msg("Network error. Please check your connection.", {icon: 5, time: 2000});
                    resetButton();
                }
            });

            function resetButton() {
                loading.classList.add('hidden');
                setTimeout(function() {
                    loading.style.display = 'none';
                }, 500);
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-regular fa-paper-plane"></i> Submit & Verify Payment';
                titleText.innerText = "Creating Secure UPI Payment Link";
                subText.innerText = "Please wait while configuration setups finalize...";
            }
        });

        // ============================================
        // PREVENT DOUBLE SUBMIT
        // ============================================
        let isSubmitting = false;
        document.getElementById('submitBtn').addEventListener('click', function() {
            if(isSubmitting) return;
            isSubmitting = true;
            setTimeout(function() {
                isSubmitting = false;
            }, 5000);
        });
    </script>

</body>
</html>
<?php
    } else {
        $res['code'] = 10000;
        $res['success'] = 'false';
        $res['message'] = 'Sorry, The system is busy, please try again later!';
        header('Content-Type: text/html; charset=utf-8');
        http_response_code(200);
        echo json_encode($res);
    }
} else {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(200);
    echo json_encode($res);
}
?>