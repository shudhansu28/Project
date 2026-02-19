<?php
/**
 * Test Payment Controller
 * Simulates a payment gateway for testing
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class TestPaymentController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new Order();
    }

    /**
     * Initiate Test Payment
     * POST /api/test-payment/initiate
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

        // Return a mock redirect URL
        // In a real gateway, this would be the payment provider's page
        // Here we just return a URL that the frontend can redirect to, 
        // which will then call the verify endpoint.

        // Actually, we can just process it immediately in 'process' endpoint
        // But to mimic the flow, let's say we return a success URL

        $successUrl = APP_URL . '/frontend/order-confirmation.html?order_id=' . $orderId . '&status=success&gateway=test';

        Response::success([
            'payment_url' => $successUrl, // Frontend will redirect here
            'mode' => 'test'
        ], 'Test payment initiated');
    }

    /**
     * Process/Verify Test Payment
     * POST /api/test-payment/process
     * This might be called by the frontend before redirecting, or we can use the 'verify' pattern
     */
    public function process()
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

        // Simulate successful payment
        $transactionId = 'TEST-TXN-' . time() . '-' . mt_rand(1000, 9999);

        if ($this->orderModel->updatePaymentStatus($orderId, 'paid', $transactionId)) {
            Response::success([
                'order_id' => $orderId,
                'transaction_id' => $transactionId,
                'status' => 'paid',
                'redirect_url' => APP_URL . '/frontend/order-confirmation.html?order_id=' . $orderId . '&status=success'
            ], 'Test payment successful');
        } else {
            Response::serverError('Failed to update order status');
        }
    }
}
