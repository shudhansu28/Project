<?php
/**
 * payment.php — Demo Payment Gateway: Payment Form Page
 * Shows order summary and lets user choose eSewa or Cash on Delivery.
 */
session_start(); // Start session (needed for passing data to confirmation)
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — Demo Gateway</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="card">

        <!-- ── Card Header ── -->
        <div class="card-header">
            <h1>🛒 Secure Checkout</h1>
            <p>Choose your preferred payment method</p>
        </div>

        <!-- ── Order Summary ── -->
        <div class="order-summary">
            <h3>Order Summary</h3>
            <div class="order-row">
                <span>Demo Product</span>
                <span>Rs. 1,200</span>
            </div>
            <div class="order-row">
                <span>Quantity</span>
                <span>× 1</span>
            </div>
            <div class="order-row">
                <span>Shipping</span>
                <span>Rs. 300</span>
            </div>
            <div class="order-row total">
                <span>Total</span>
                <span class="amount">Rs. 1,500</span>
            </div>
        </div>

        <!-- ── Payment Method Tabs ── -->
        <div class="payment-tabs">
            <!-- Tab: eSewa -->
            <button class="tab-btn" id="tab-esewa" type="button">
                <span class="tab-icon">💚</span> eSewa
            </button>
            <!-- Tab: Cash on Delivery -->
            <button class="tab-btn" id="tab-cod" type="button">
                <span class="tab-icon">📦</span> Cash on Delivery
            </button>
        </div>

        <!-- ══════════════════════════════════════════
         SECTION 1: eSewa Payment Form
    ══════════════════════════════════════════ -->
        <div class="payment-section" id="section-esewa">

            <!-- eSewa Logo / Branding -->
            <div class="esewa-logo">
                <div class="esewa-logo-icon">e</div>
                <div>
                    <div class="esewa-logo-text">eSewa</div>
                    <div class="esewa-logo-sub">Nepal's #1 Digital Wallet</div>
                </div>
            </div>

            <!-- eSewa Form — posts to process_payment.php -->
            <form id="esewa-form" action="process_payment.php" method="POST" novalidate>
                <!-- Hidden: identifies which payment method was chosen -->
                <input type="hidden" name="payment_method" value="esewa">
                <!-- Hidden: total amount -->
                <input type="hidden" name="amount" value="1500">

                <!-- eSewa ID (phone number) -->
                <div class="form-group">
                    <label for="esewa-phone">eSewa ID (Phone Number)</label>
                    <input type="tel" id="esewa-phone" name="esewa_phone" placeholder="98XXXXXXXX" maxlength="10"
                        autocomplete="off">
                    <span class="error-msg"></span>
                </div>

                <!-- eSewa Password -->
                <div class="form-group">
                    <label for="esewa-password">eSewa Password</label>
                    <input type="password" id="esewa-password" name="esewa_password" placeholder="Enter your password"
                        autocomplete="off">
                    <span class="error-msg"></span>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-esewa" id="esewa-btn">
                    <span id="esewa-spinner" class="spinner"></span>
                    💚 Pay with eSewa — Rs. 1,500
                </button>
            </form>

        </div><!-- /section-esewa -->


        <!-- ══════════════════════════════════════════
         SECTION 2: Cash on Delivery Form
    ══════════════════════════════════════════ -->
        <div class="payment-section" id="section-cod">

            <!-- COD Info Message -->
            <div class="cod-info">
                <span class="cod-info-icon">🚚</span>
                <p>You will pay <strong>Rs. 1,500</strong> when your order arrives at your doorstep.</p>
            </div>

            <!-- COD Form — posts to process_payment.php -->
            <form id="cod-form" action="process_payment.php" method="POST" novalidate>
                <!-- Hidden: identifies payment method -->
                <input type="hidden" name="payment_method" value="cod">
                <!-- Hidden: total amount -->
                <input type="hidden" name="amount" value="1500">

                <!-- Full Name -->
                <div class="form-group">
                    <label for="cod-name">Full Name</label>
                    <input type="text" id="cod-name" name="cod_name" placeholder="e.g. Ram Bahadur Thapa"
                        autocomplete="name">
                    <span class="error-msg"></span>
                </div>

                <!-- Phone Number -->
                <div class="form-group">
                    <label for="cod-phone">Phone Number</label>
                    <input type="tel" id="cod-phone" name="cod_phone" placeholder="98XXXXXXXX" maxlength="10"
                        autocomplete="tel">
                    <span class="error-msg"></span>
                </div>

                <!-- Delivery Address -->
                <div class="form-group">
                    <label for="cod-address">Delivery Address</label>
                    <textarea id="cod-address" name="cod_address"
                        placeholder="e.g. Kathmandu, Baneshwor, Ward No. 10"></textarea>
                    <span class="error-msg"></span>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-cod" id="cod-btn">
                    <span id="cod-spinner" class="spinner"></span>
                    📦 Place Order — Rs. 1,500
                </button>
            </form>

        </div><!-- /section-cod -->

    </div><!-- /card -->

    <script src="script.js"></script>
</body>

</html>