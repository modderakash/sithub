<?php
include("../serive/samparka.php");
session_start();

$ramt = isset($_GET['amount']) ? htmlspecialchars(mysqli_real_escape_string($conn, $_GET['amount'])) : "500.00";
$uid = isset($_GET['uid']) ? htmlspecialchars(mysqli_real_escape_string($conn, $_GET['uid'])) : '1';

if (strpos($ramt, '.') === false) { $ramt = $ramt . '.00'; }
$serial = 'P' . date("Ymd") . time() . rand(1000, 9999);

// UPI Logic
$s_upi = "SELECT maulya FROM deyya WHERE sthiti='1' ORDER BY RAND() LIMIT 1";
$r_upi = mysqli_query($conn, $s_upi);
$f_upi = mysqli_fetch_array($r_upi);
$upi_id = $f_upi ? $f_upi['maulya'] : 'merchant@upi';

$qrData = "upi://pay?pa=" . urlencode($upi_id) . "&pn=Merchant&am=" . $ramt . "&cu=INR";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UPI Payment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-purple: #7a44bb;
            --bg-color: #ffffff;
            --text-dark: #333333;
            --text-muted: #666666;
            --border-color: #e0e0e0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-dark);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        /* Initial hidden class for main container */
        .payment-container {
            width: 100%;
            max-width: 450px;
            background: var(--bg-color);
            padding-bottom: 30px;
            display: none; /* Controlled via JS after animation */
        }

        /* Top Purple Header Band */
        .header-band {
            background: var(--primary-purple);
            padding: 15px;
            color: #ffffff;
            text-align: center;
            font-size: 1.3rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .amount-section {
            text-align: center;
            padding: 20px;
        }

        .amount-label {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 5px;
        }

        .amount-val {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-purple);
            margin-bottom: 5px;
        }

        .timer-display {
            color: #d32f2f;
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .qr-wrapper {
            display: flex;
            justify-content: center;
            margin: 10px 0;
        }

        .qr-box {
            padding: 5px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: #fff;
        }

        .instruction-text {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 8px;
        }

        .apps-headline {
            padding: 15px 20px 5px 20px;
            font-size: 0.9rem;
            color: #000;
        }

        /* Payment Apps List Style */
        .payment-apps {
            padding: 0 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .app-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            padding: 14px 18px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .app-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .app-icon {
            width: 30px;
            height: 30px;
            object-fit: contain;
        }

        .app-name {
            font-weight: 500;
            font-size: 1rem;
            color: #000;
        }

        .hand-icon {
            color: var(--primary-purple);
            font-size: 1.1rem;
        }

        /* Manual Transfer Card Section */
        .manual-transfer-section {
            margin: 20px;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: #ffffff;
        }

        .manual-title {
            font-size: 1rem;
            font-weight: bold;
            margin-bottom: 15px;
            color: #000;
        }

        .step-txt {
            font-size: 0.9rem;
            color: #000;
            margin-bottom: 8px;
        }

        .upi-copy-container {
            display: flex;
            background: #f8f9fa;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            margin-bottom: 15px;
            align-items: center;
        }

        .upi-id-field {
            flex: 1;
            padding: 12px;
            font-size: 0.95rem;
            color: var(--primary-purple);
            background: transparent;
            border: none;
            outline: none;
            font-weight: 500;
        }

        .copy-btn {
            background: var(--primary-purple);
            color: #fff;
            border: none;
            padding: 0 20px;
            height: 100%;
            align-self: stretch;
            font-size: 0.9rem;
            cursor: pointer;
            font-weight: 500;
        }

        .utr-input-wrapper {
            margin-top: 5px;
            margin-bottom: 15px;
        }

        .utr-field {
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--border-color);
            padding: 12px;
            border-radius: 6px;
            color: #000;
            font-size: 0.95rem;
            outline: none;
        }

        .submit-btn {
            width: 100%;
            background: var(--primary-purple);
            color: #fff;
            border: none;
            padding: 14px;
            font-size: 1rem;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .footer-note {
            text-align: center;
            font-weight: bold;
            font-size: 0.95rem;
            color: #000;
            margin-top: 20px;
        }

        /* Clean White Fullscreen Secure Loading Screen */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #ffffff;
            z-index: 9999;
            display: flex; /* Initially flex to show the opening animation */
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .secure-anim-box {
            position: relative;
            width: 90px;
            height: 90px;
            margin-bottom: 25px;
        }

        /* Secure Timer & Progress Arc Animation */
        .secure-circle {
            width: 100%;
            height: 100%;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-purple);
            border-radius: 50%;
            animation: spinArc 1.2s linear infinite;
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

        .loading-title {
            color: #000000;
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

        @keyframes spinArc {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes lockPulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.9; }
            50% { transform: translate(-50%, -50%) scale(1.15); opacity: 1; }
        }
    </style>
</head>
<body>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="secure-anim-box">
            <div class="secure-circle"></div>
            <i class="fa-solid fa-lock secure-shield-center"></i>
        </div>
        <div class="loading-title" id="loadingTitle">Creating Secure UPI Payment Link</div>
        <div class="loading-subtext" id="loadingSubtext">Please wait while configuration setups finalize...</div>
    </div>

    <div class="payment-container" id="mainPaymentCard">
        <div class="header-band">
            <i class="fa-solid fa-shield-halved"></i> Payment
        </div>

        <div class="amount-section">
            <div class="amount-label">Amount Payable</div>
            <div class="amount-val">₹<?php echo $ramt; ?></div>
            <div class="timer-display" id="timer">04:36</div>
            
            <div class="qr-wrapper">
                <div class="qr-box">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?php echo urlencode($qrData); ?>" alt="QR Code">
                </div>
            </div>
            <div class="instruction-text">Use Mobile Scan code to pay</div>
        </div>

        <div class="apps-headline">Choose a payment method to pay</div>
        <div class="payment-apps">
            <div class="app-row" onclick="openApp('paytm')">
                <div class="app-info">
                    <img src="https://img.icons8.com/color/48/paytm.png" class="app-icon" alt="Paytm">
                    <span class="app-name">PayTm</span>
                </div>
                <i class="fa-solid fa-hand-pointer hand-icon"></i>
            </div>
            <div class="app-row" onclick="openApp('phonepe')">
                <div class="app-info">
                    <img src="https://img.icons8.com/color/48/phonepe.png" class="app-icon" alt="PhonePe">
                    <span class="app-name">PhonePe</span>
                </div>
                <i class="fa-solid fa-hand-pointer hand-icon"></i>
            </div>
            <div class="app-row" onclick="openApp('googlepay')">
                <div class="app-info">
                    <img src="https://img.icons8.com/color/48/google-pay.png" class="app-icon" alt="Google Pay">
                    <span class="app-name">Google Pay</span>
                </div>
                <i class="fa-solid fa-hand-pointer hand-icon"></i>
            </div>
        </div>

        <div class="manual-transfer-section">
            <div class="manual-title">Manual transfer</div>
            
            <div class="step-txt">1. Copy the below given UPI.</div>
            <div class="upi-copy-container">
                <input type="text" class="upi-id-field" id="upiId" value="<?php echo $upi_id; ?>" readonly>
                <button class="copy-btn" onclick="copyUpi()">Copy</button>
            </div>

            <div class="step-txt">2. Need to enter your 12 Ref No (UTR).</div>
            <div class="utr-input-wrapper">
                <input type="text" class="utr-field" id="utrNumber" placeholder="Please Input 12 digit UTR" maxlength="12">
            </div>

            <button class="submit-btn" id="submitBtn" onclick="processDeposit()">Submit</button>
        </div>

        <div class="footer-note">Don't worry. Your money is safe!</div>
    </div>

    <script>
        // Automatic Entry Animation Handler (Runs for 2.5 seconds)
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                const loading = document.getElementById('loadingOverlay');
                const mainContent = document.getElementById('mainPaymentCard');
                
                // Hide loading overlay and show full content smoothly
                loading.style.display = 'none';
                mainContent.style.display = 'block';
            }, 2500); // 2.5 Seconds Delay
        });

        // Real-time Countdown Timer
        let time = 276; // 4 minutes 36 seconds
        const timerElement = document.getElementById('timer');
        setInterval(() => {
            if(time <= 0) return;
            time--;
            let minutes = Math.floor(time / 60);
            let seconds = time % 60;
            timerElement.innerText = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }, 1000);

        function copyUpi() {
            const upiField = document.getElementById('upiId');
            upiField.select();
            upiField.setSelectionRange(0, 99999);
            document.execCommand('copy');
            alert('UPI ID Copied Successfully!');
        }

        function openApp(app) {
            const qrData = "<?php echo $qrData; ?>";
            if (app === 'paytm') window.location.href = "paytmmp://pay?" + qrData.split('?')[1];
            if (app === 'phonepe') window.location.href = "phonepe://pay?" + qrData.split('?')[1];
            if (app === 'googlepay') window.location.href = "gpay://upi/pay?" + qrData.split('?')[1];
        }

        function processDeposit() {
            const utr = document.getElementById('utrNumber').value.trim();
            const btn = document.getElementById('submitBtn');
            const loading = document.getElementById('loadingOverlay');
            const titleText = document.getElementById('loadingTitle');
            const subText = document.getElementById('loadingSubtext');

            // Validate UTR
            if(utr.length !== 12 || isNaN(utr)) {
                alert("Please enter a valid 12-digit UTR number");
                return;
            }

            // Show loading overlay with verification message
            titleText.innerText = "Verifying UTR Reference...";
            subText.innerText = "Please wait while your transaction ref number checks out...";
            
            btn.disabled = true;
            loading.style.display = 'flex';

            const data = new URLSearchParams({
                amt: '<?php echo $ramt; ?>',
                refnum: utr,
                userId: '<?php echo $uid; ?>',
                srl: '<?php echo $serial; ?>'
            });

            fetch('adddeposit.php', { 
                method: 'POST', 
                body: data,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                }
            })
            .then(response => response.json()) // Parse response as JSON
            .then(data => {
                // Check if response is successful
                if(data.success === "true" || data.code === 1 || data.status === "success") {
                    // Success - redirect to deposit confirmation
                    window.location.href = "depositconfirm.php?amt=<?php echo $ramt; ?>&utr=" + utr;
                } else {
                    // Failed - show error message from server
                    loading.style.display = 'none';
                    btn.disabled = false;
                    titleText.innerText = "Creating Secure UPI Payment Link";
                    subText.innerText = "Please wait while configuration setups finalize...";
                    
                    // Show error message from server response
                    let errorMsg = data.message || "UTR Verification Failed. Please try again.";
                    alert("UTR Verification Failed: " + errorMsg);
                }
            })
            .catch(error => {
                // Network or parsing error
                loading.style.display = 'none';
                btn.disabled = false;
                titleText.innerText = "Creating Secure UPI Payment Link";
                subText.innerText = "Please wait while configuration setups finalize...";
                
                alert("Network Error: " + error.message + ". Please check your connection and try again.");
            });
        }
    </script>
</body>
</html>