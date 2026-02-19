<?php
/**
 * confirmation.php — Demo Payment Gateway: Success / Confirmation Page
 *
 * Reads order details from the PHP session and displays:
 *   - Animated checkmark
 *   - Order ID, amount, payment method, date/time
 *   - Print Receipt and Go Back buttons
 */

session_start(); // Must start session on every page

// ── Guard: redirect if no order in session ─────────────
// This prevents users from accessing this page directly
if (!isset($_SESSION['order'])) {
    header('Location: payment.php');
    exit;
}

// ── Read order data from session ───────────────────────
$order = $_SESSION['order'];

$order_id = htmlspecialchars($order['order_id']);
$amount = number_format((int) $order['amount']); // e.g. "1,500"
$payment_method = $order['payment_method'];              // 'esewa' or 'cod'
$status = htmlspecialchars($order['status']);
$timestamp = htmlspecialchars($order['timestamp']);

// ── Decide display strings based on payment method ─────
if ($payment_method === 'esewa') {
    $title = '🎉 Payment Successful!';
    $subtitle = 'Your eSewa payment has been processed.';
    $method_label = 'eSewa';
    $circle_class = ''; // green (default)
} else {
    // Cash on Delivery
    $title = '📦 Order Placed!';
    $subtitle = 'Your order is confirmed. Pay on delivery.';
    $method_label = 'Cash on Delivery';
    $circle_class = 'cod'; // orange
}

// ── Clear the session order after reading ──────────────
// (So refreshing the page doesn't re-show the confirmation)
// Uncomment the line below in production:
// unset($_SESSION['order']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed — Demo Gateway</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="card">
        <div class="confirmation-card">

            <!-- ── Animated Checkmark ── -->
            <div class="checkmark-circle <?= $circle_class ?>">
                <span class="checkmark-icon">✓</span>
            </div>

            <!-- ── Title & Subtitle ── -->
            <h1 class="confirmation-title">
                <?= $title ?>
            </h1>
            <p class="confirmation-subtitle">
                <?= $subtitle ?>
            </p>

            <!-- ── Receipt / Order Details ── -->
            <div class="receipt">

                <div class="receipt-row">
                    <span class="receipt-label">Order ID</span>
                    <span class="receipt-value">
                        <?= $order_id ?>
                    </span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Amount</span>
                    <span class="receipt-value highlight">Rs.
                        <?= $amount ?>
                    </span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Payment Method</span>
                    <span class="receipt-value">
                        <?= $method_label ?>
                    </span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Status</span>
                    <span class="receipt-value">
                        <?= $status ?>
                    </span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Date &amp; Time</span>
                    <span class="receipt-value">
                        <?= $timestamp ?>
                    </span>
                </div>

            </div><!-- /receipt -->

            <!-- ── Action Buttons ── -->
            <div class="confirm-actions">

                <!-- Print Receipt: opens browser print dialog -->
                <button class="btn btn-print" onclick="window.print()">
                    🖨️ Print Receipt
                </button>

                <!-- Go Back: returns to payment form -->
                <a href="payment.php" class="btn btn-back">
                    ← Go Back
                </a>

            </div>

        </div><!-- /confirmation-card -->
    </div><!-- /card -->

</body>

</html>