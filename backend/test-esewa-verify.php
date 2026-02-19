<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

// 1. Insert Dummy Order
$db = new Database();
$conn = $db->getConnection();

$orderNumber = 'ORD-TEST-' . time();
$totalAmount = 100.00;

try {
    // Check if user 1 exists (assuming seeded)
    $stmt = $conn->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch();
    if (!$user)
        die("No user found to create order for.\n");
    $userId = $user['id'];

    $conn->beginTransaction();

    // Cleanup old test orders
    $conn->query("DELETE FROM orders WHERE order_number LIKE 'ORD-TEST-%'");

    $query = "INSERT INTO orders (order_number, user_id, subtotal, total_amount, discount_amount, shipping_charge, tax_amount, coupon_code, payment_method, payment_status, order_status, shipping_address, billing_address) 
              VALUES (:order, :user, :subtotal, :amount, 0, 0, 0, NULL, 'esewa', 'pending', 'pending', '{}', '{}')";
    $stmt = $conn->prepare($query);
    $stmt->execute([
        ':order' => $orderNumber,
        ':user' => $userId,
        ':subtotal' => $totalAmount,
        ':amount' => $totalAmount
    ]);
    $orderId = $conn->lastInsertId();
    $conn->commit();

    echo "Created Dummy Order #$orderId ($orderNumber)\n";

    // 2. Generate eSewa Payload
    $message = "total_amount=" . number_format($totalAmount, 2, '.', '') . ",transaction_uuid=" . $orderNumber . ",product_code=" . ESEWA_MERCHANT_ID;
    $s = hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true);
    $signature = base64_encode($s);

    $data = [
        'total_amount' => number_format($totalAmount, 2, '.', ''), // eSewa usually returns formatted amount? Or string?
        'transaction_uuid' => $orderNumber,
        'product_code' => ESEWA_MERCHANT_ID,
        'transaction_code' => 'TEST-' . time(),
        'status' => 'COMPLETE',
        'signature' => $signature,
        'signed_field_names' => 'total_amount,transaction_uuid,product_code'
    ];

    $encodedData = base64_encode(json_encode($data));

    echo "Generated Payload (decoded): " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
    echo "Generated Message: $message\n";
    echo "Generated Signature: $signature\n";

    // 3. Simulate Verification Logic (Internal Check)
    echo "\n--- Simulating Verification Logic ---\n";

    $decodedData = json_decode(base64_decode($encodedData), true);
    $v_total_amount = $decodedData['total_amount'];
    $v_transaction_uuid = $decodedData['transaction_uuid'];
    $v_product_code = $decodedData['product_code'];
    $v_signature = $decodedData['signature'];

    $v_message = "total_amount=" . $v_total_amount . ",transaction_uuid=" . $v_transaction_uuid . ",product_code=" . $v_product_code;
    $v_s = hash_hmac('sha256', $v_message, ESEWA_SECRET_KEY, true);
    $v_expectedSignature = base64_encode($v_s);

    echo "Reconstructed Message: $v_message\n";
    echo "Expected Signature: $v_expectedSignature\n";

    if ($v_signature === $v_expectedSignature) {
        echo "MATCH: Signature verification PASSED.\n";
    } else {
        echo "MISMATCH: Signature verification FAILED.\n";
    }

    // 4. Verify Order Update (simulate controller update)
    if ($v_signature === $v_expectedSignature) {
        // Update payment status
        $query = "UPDATE orders SET payment_status = 'paid', transaction_id = :txn WHERE order_number = :ord";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([':txn' => $decodedData['transaction_code'], ':ord' => $v_transaction_uuid])) {
            echo "Order status updated successfully.\n";
        } else {
            echo "Failed to update order status.\n";
        }
    }

} catch (Exception $e) {
    if ($conn->inTransaction())
        $conn->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
