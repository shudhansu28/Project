<?php
/**
 * eSewa Payment Controller
 * Handles eSewa 2.0 payment initiation and verification
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class EsewaController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new Order();
    }

    /**
     * Initiate eSewa Payment
     * POST /api/esewa/initiate
     */
    public function initiate()
    {
        $user = AuthMiddleware::authenticate();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['order_id'])) {
            Response::error('Order ID is required');
        }

        $orderId = $data['order_id'];
        $order = $this->orderModel->getById($orderId);

        if (!$order) {
            Response::notFound('Order not found');
        }

        if ($order['user_id'] != $user['id']) {
            Response::error('Unauthorized', 403);
        }


        // Preparation for eSewa 2.0
        $amount = (float) $order['total_amount'];
        $tax_amount = 0;
        $product_service_charge = 0;
        $product_delivery_charge = 0;
        $total_amount = $amount + $tax_amount + $product_service_charge + $product_delivery_charge;

        // transaction_uuid must be unique. Using order_number is good.
        $transaction_uuid = $order['order_number'];
        $product_code = ESEWA_MERCHANT_ID;
        $secret = ESEWA_SECRET_KEY;

        // Message to sign
        $message = "total_amount=" . number_format($total_amount, 2, '.', '') . ",transaction_uuid=" . $transaction_uuid . ",product_code=" . $product_code;

        // Generate HMAC SHA256 signature
        $s = hash_hmac('sha256', $message, $secret, true);
        $signature = base64_encode($s);

        $formData = [
            'amount' => number_format($amount, 2, '.', ''),
            'tax_amount' => number_format($tax_amount, 2, '.', ''),
            'product_service_charge' => number_format($product_service_charge, 2, '.', ''),
            'product_delivery_charge' => number_format($product_delivery_charge, 2, '.', ''),
            'total_amount' => number_format($total_amount, 2, '.', ''),
            'transaction_uuid' => $transaction_uuid,
            'product_code' => $product_code,
            'success_url' => APP_URL . '/frontend/order-confirmation.html',
            'failure_url' => APP_URL . '/frontend/cart.html',
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
            'signature' => $signature,
            'esewa_url' => ESEWA_URL
        ];

        Response::success($formData, 'eSewa initiation data generated');
    }

    /**
     * Verify eSewa Payment
     * GET /api/esewa/verify
     */
    public function verify()
    {
        if (!isset($_GET['data'])) {
            Response::error('Response data missing from eSewa');
        }

        $encodedData = $_GET['data'];
        $decodedData = json_decode(base64_decode($encodedData), true);

        if (!$decodedData) {
            Response::error('Invalid data received from eSewa');
        }

        // Verify status
        if ($decodedData['status'] !== 'COMPLETE') {
            Response::error('Payment status: ' . $decodedData['status']);
        }

        // Verify signature returned by eSewa
        $total_amount = $decodedData['total_amount'];
        $transaction_uuid = $decodedData['transaction_uuid'];
        $product_code = $decodedData['product_code'];
        $signature = $decodedData['signature'];

        $message = "total_amount=" . $total_amount . ",transaction_uuid=" . $transaction_uuid . ",product_code=" . $product_code;
        $s = hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true);
        $expectedSignature = base64_encode($s);

        // Debug logging
        error_log("eSewa Verify: Received Data: " . json_encode($decodedData));
        error_log("eSewa Verify: Constructed Message: " . $message);
        error_log("eSewa Verify: Calculated Signature: " . $expectedSignature);
        error_log("eSewa Verify: Received Signature: " . $signature);

        if ($signature !== $expectedSignature) {
            // For debugging purposes, include details
            $debug = "Message: $message | Expected: $expectedSignature | Received: $signature";
            Response::error('Signature mismatch. ' . $debug);
        }

        // Find order by order_number (transaction_uuid)
        $query = "SELECT id FROM orders WHERE order_number = :order_number LIMIT 1";
        $stmt = $this->orderModel->conn->prepare($query);
        $stmt->bindParam(':order_number', $transaction_uuid);
        $stmt->execute();
        $order = $stmt->fetch();

        if (!$order) {
            Response::notFound('Order not found for transaction: ' . $transaction_uuid);
        }

        // Update payment status
        $success = $this->orderModel->updatePaymentStatus(
            $order['id'],
            'paid',
            $decodedData['transaction_code']
        );

        if ($success) {
            Response::success(['order_id' => $order['id']], 'Payment verified and order updated');
        } else {
            Response::serverError('Failed to update order status');
        }
    }
}
