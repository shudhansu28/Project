<?php
/**
 * process_payment.php — Demo Payment Gateway: Backend Processor
 *
 * Receives POST data from payment.php, validates fields,
 * generates a random Order ID, stores data in session,
 * then redirects to confirmation.php.
 *
 * DEMO RULES:
 *   - eSewa: any 10-digit phone + any password = success
 *   - COD:   any valid name, phone, address = success
 */

session_start(); // Must start session on every page

// ── Only accept POST requests ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // If someone visits this URL directly, send them back
    header('Location: payment.php');
    exit;
}

// ── Read and sanitize POST data ────────────────────────
$payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
$amount = isset($_POST['amount']) ? (int) $_POST['amount'] : 0;

// ── Server-side Validation ─────────────────────────────
$errors = []; // Collect any validation errors

if ($payment_method === 'esewa') {

    // --- eSewa Validation ---
    $esewa_phone = isset($_POST['esewa_phone']) ? trim($_POST['esewa_phone']) : '';
    $esewa_password = isset($_POST['esewa_password']) ? trim($_POST['esewa_password']) : '';

    // Phone must be exactly 10 digits
    if (!preg_match('/^\d{10}$/', $esewa_phone)) {
        $errors[] = 'eSewa ID must be a 10-digit phone number.';
    }

    // Password must not be empty
    if (empty($esewa_password)) {
        $errors[] = 'eSewa password cannot be empty.';
    }

} elseif ($payment_method === 'cod') {

    // --- Cash on Delivery Validation ---
    $cod_name = isset($_POST['cod_name']) ? trim($_POST['cod_name']) : '';
    $cod_phone = isset($_POST['cod_phone']) ? trim($_POST['cod_phone']) : '';
    $cod_address = isset($_POST['cod_address']) ? trim($_POST['cod_address']) : '';

    // Name must not be empty
    if (empty($cod_name)) {
        $errors[] = 'Full name is required.';
    }

    // Phone must be 10 digits
    if (!preg_match('/^\d{10}$/', $cod_phone)) {
        $errors[] = 'Phone number must be 10 digits.';
    }

    // Address must not be empty
    if (empty($cod_address)) {
        $errors[] = 'Delivery address is required.';
    }

} else {
    // Unknown payment method
    $errors[] = 'Invalid payment method selected.';
}

// ── If validation failed, redirect back with error ─────
if (!empty($errors)) {
    // Store errors in session to display on payment page (optional)
    $_SESSION['payment_errors'] = $errors;
    header('Location: payment.php');
    exit;
}

// ── Generate a random Order ID ─────────────────────────
// Format: ORD-XXXXXX (6 random uppercase alphanumeric chars)
$order_id = 'ORD-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

// ── Store order details in session ────────────────────
$_SESSION['order'] = [
    'order_id' => $order_id,
    'amount' => $amount,
    'payment_method' => $payment_method,
    'status' => ($payment_method === 'esewa') ? 'Paid' : 'Pending (COD)',
    'timestamp' => date('Y-m-d H:i:s'), // e.g. 2026-02-18 23:39:47
];

// ── Redirect to confirmation page ─────────────────────
header('Location: confirmation.php');
exit;
