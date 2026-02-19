<?php
/**
 * mock-esewa.php — Local eSewa Payment Simulator
 *
 * Simulates eSewa's payment page (https://rc-epay.esewa.com.np) for local
 * development. Accepts the same POST parameters as the real eSewa gateway,
 * shows an eSewa-branded UI, and on "Pay" generates a correctly-signed
 * response that the EsewaController::verify() endpoint can validate — so the
 * entire flow works end-to-end without ever hitting eSewa's servers.
 *
 * USAGE: Set ESEWA_URL in backend/config/app.php to this file's URL.
 *   define('ESEWA_URL', 'http://localhost:8080/E-commerce1/payment-demo/mock-esewa.php');
 */

// ── eSewa sandbox secret key (publicly documented test key) ──────────────────
define('MOCK_SECRET_KEY', '8gBm/:&EnhH.1/q');

// ── Handle "Pay" button submission ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {

    $total_amount = $_POST['total_amount'] ?? '0.00';
    $transaction_uuid = $_POST['transaction_uuid'] ?? '';
    $product_code = $_POST['product_code'] ?? '';
    $success_url = $_POST['success_url'] ?? '';

    // Generate a fake transaction code
    $transaction_code = 'MOCK' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

    // Build the signed message exactly as eSewa does
    $message = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
    $signature = base64_encode(hash_hmac('sha256', $message, MOCK_SECRET_KEY, true));

    // Build the response payload (mirrors real eSewa response)
    $responseData = [
        'total_amount' => $total_amount,
        'transaction_uuid' => $transaction_uuid,
        'product_code' => $product_code,
        'transaction_code' => $transaction_code,
        'status' => 'COMPLETE',
        'signature' => $signature,
        'signed_field_names' => 'total_amount,transaction_uuid,product_code',
    ];

    $encodedData = base64_encode(json_encode($responseData));

    // Redirect to success_url with ?data= just like real eSewa does
    $separator = (strpos($success_url, '?') !== false) ? '&' : '?';
    $redirectUrl = $success_url . $separator . 'data=' . urlencode($encodedData);

    header('Location: ' . $redirectUrl);
    exit;
}

// ── Handle "Cancel" button ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $failure_url = $_POST['failure_url'] ?? 'javascript:history.back()';
    header('Location: ' . $failure_url);
    exit;
}

// ── Read incoming form fields (from checkout page auto-submit) ───────────────
$amount = isset($_POST['total_amount']) ? htmlspecialchars($_POST['total_amount']) : '0.00';
$transaction_uuid = isset($_POST['transaction_uuid']) ? htmlspecialchars($_POST['transaction_uuid']) : '';
$product_code = isset($_POST['product_code']) ? htmlspecialchars($_POST['product_code']) : '';
$success_url = isset($_POST['success_url']) ? htmlspecialchars($_POST['success_url']) : '';
$failure_url = isset($_POST['failure_url']) ? htmlspecialchars($_POST['failure_url']) : '';

$formatted_amount = 'Rs. ' . number_format((float) $amount, 2);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eSewa — Secure Payment (TEST MODE)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .card {
            background: #fff;
            border-radius: 8px;
            width: 100%;
            max-width: 400px;
            overflow: hidden;
            border: 1px solid #ddd;
        }

        /* ── Header ── */
        .header {
            background: #60c140;
            padding: 1.2rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .header-logo {
            width: 40px; height: 40px;
            background: #fff;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; font-weight: 800;
            color: #60c140;
        }
        .header-info h1 { color: #fff; font-size: 1.1rem; font-weight: 700; }
        .header-info p  { color: rgba(255,255,255,0.85); font-size: 0.75rem; margin-top: 2px; }

        /* ── Test badge ── */
        .test-badge {
            background: #fff8e1;
            border-bottom: 1px solid #ffe082;
            color: #795548;
            font-size: 0.75rem;
            font-weight: 500;
            text-align: center;
            padding: 0.4rem 1rem;
        }

        /* ── Body ── */
        .body { padding: 1.25rem 1.5rem; }

        /* Amount block */
        .amount-block {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
            text-align: center;
        }
        .amount-label { font-size: 0.75rem; color: #888; font-weight: 500; }
        .amount-value { font-size: 1.5rem; font-weight: 700; color: #333; margin-top: 0.2rem; }
        .txn-id { font-size: 0.7rem; color: #aaa; margin-top: 0.25rem; }

        /* Balance block */
        .balance-block {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 0.6rem 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .balance-label { font-size: 0.8rem; color: #666; }
        .balance-amount { font-size: 0.9rem; font-weight: 600; color: #2e7d32; }

        /* Credentials */
        .cred-section { margin-bottom: 0.9rem; }
        .cred-section label {
            display: block;
            font-size: 0.78rem;
            font-weight: 500;
            color: #555;
            margin-bottom: 0.3rem;
        }
        .cred-section input {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 0.85rem;
            color: #444;
            background: #fafafa;
            cursor: not-allowed;
            outline: none;
        }
        .cred-hint { font-size: 0.68rem; color: #aaa; margin-top: 0.25rem; }

        /* Buttons */
        .btn-pay {
            width: 100%;
            padding: 0.75rem;
            background: #60c140;
            color: #fff;
            font-size: 0.95rem;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 0.4rem;
        }
        .btn-pay:hover { background: #52a836; }

        .btn-cancel {
            display: block;
            text-align: center;
            width: 100%;
            padding: 0.6rem;
            background: #fff;
            color: #888;
            font-size: 0.8rem;
            font-weight: 500;
            border: 1px solid #ddd;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 0.5rem;
        }
        .btn-cancel:hover { background: #f5f5f5; }

        /* Footer */
        .footer {
            border-top: 1px solid #eee;
            padding: 0.7rem 1.5rem;
            text-align: center;
            font-size: 0.68rem;
            color: #aaa;
        }
        .footer-lock { font-size: 0.8rem; }

        /* Loading overlay */
        .loading-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(255,255,255,0.8);
            z-index: 999;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0.8rem;
        }
        .loading-overlay.active { display: flex; }
        .spinner {
            width: 36px; height: 36px;
            border: 4px solid #ddd;
            border-top-color: #60c140;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        .loading-overlay p { color: #555; font-weight: 500; font-size: 0.9rem; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>

<body>

    <!-- Loading overlay (shown while redirecting) -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
        <p>Processing payment…</p>
    </div>

    <div class="card">

        <!-- Header -->
        <div class="header">
            <div class="header-logo">e</div>
            <div class="header-info">
                <h1>eSewa</h1>
                <p>Nepal's #1 Digital Wallet</p>
            </div>
        </div>

        <!-- Test mode banner -->
        <div class="test-badge">
            ⚠️ TEST MODE — No real transaction will be processed
        </div>

        <!-- Body -->
        <div class="body">

            <!-- Amount -->
            <div class="amount-block">
                <div class="amount-label">Payment Amount</div>
                <div class="amount-value">
                    <?= $formatted_amount ?>
                </div>
                <div class="txn-id">Order:
                    <?= $transaction_uuid ?>
                </div>
            </div>

            <!-- Simulated balance -->
            <div class="balance-block">
                <span class="balance-label">💰 Available Balance</span>
                <span class="balance-amount">Rs. 10,00,000.00</span>
            </div>

            <!-- Pre-filled test credentials (read-only) -->
            <div class="cred-section">
                <label>eSewa ID (Test Account)</label>
                <input type="text" value="9806800001" readonly>
                <div class="cred-hint">Pre-filled with official eSewa sandbox test account</div>
            </div>
            <div class="cred-section">
                <label>Password</label>
                <input type="password" value="Nepal@123" readonly>
                <div class="cred-hint">Test password — click Pay to simulate success</div>
            </div>

            <!-- Pay form -->
            <form id="payForm" method="POST" action="">
                <input type="hidden" name="action" value="pay">
                <input type="hidden" name="total_amount" value="<?= $amount ?>">
                <input type="hidden" name="transaction_uuid" value="<?= $transaction_uuid ?>">
                <input type="hidden" name="product_code" value="<?= $product_code ?>">
                <input type="hidden" name="success_url" value="<?= $success_url ?>">
                <button type="submit" class="btn-pay" id="payBtn">
                    ✅ Pay
                    <?= $formatted_amount ?>
                </button>
            </form>

            <!-- Cancel form -->
            <form method="POST" action="">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="failure_url" value="<?= $failure_url ?>">
                <button type="submit" class="btn-cancel">✕ Cancel Payment</button>
            </form>

        </div><!-- /body -->

        <!-- Footer -->
        <div class="footer">
            <span class="footer-lock">🔒</span>
            Secured by eSewa · 256-bit SSL Encryption
        </div>

    </div><!-- /card -->

    <script>
        document.getElementById('payForm').addEventListener('submit', function () {
            document.getElementById('payBtn').disabled = true;
            document.getElementById('payBtn').textContent = 'Processing…';
            document.getElementById('loadingOverlay').classList.add('active');
        });
    </script>

</body>

</html>