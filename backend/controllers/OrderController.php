<?php
/**
 * Order Controller
 * Handles order creation and management
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class OrderController
{

    private $orderModel;
    private $cartModel;
    private $productModel;
    private $validator;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->cartModel = new Cart();
        $this->productModel = new Product();
        $this->validator = new Validator();
    }

    /**
     * Create new order from cart
     * POST /api/orders
     */
    public function create()
    {
        $user = AuthMiddleware::authenticate();
        $data = json_decode(file_get_contents('php://input'), true);

        // Validation
        $rules = [
            'payment_method' => 'required|in:esewa,test,cod'
        ];

        if (!$this->validator->validate($data, $rules)) {
            Response::validationError($this->validator->getErrors());
        }

        // Validate shipping address
        if (!isset($data['shipping_address']) || !is_array($data['shipping_address'])) {
            Response::error('Shipping address is required', 400);
        }

        $addressRules = [
            'full_name' => 'required',
            'phone' => 'required|phone',
            'address_line1' => 'required',
            'city' => 'required',
            'state' => 'required',
            'postal_code' => 'required'
        ];

        if (!$this->validator->validate($data['shipping_address'], $addressRules)) {
            Response::validationError($this->validator->getErrors());
        }

        // Get cart items
        $cartSummary = $this->cartModel->getCartSummary($user['id']);

        if (empty($cartSummary['items'])) {
            Response::error('Cart is empty', 400);
        }

        // Verify stock availability for all items
        foreach ($cartSummary['items'] as $item) {
            if (!$this->productModel->hasStock($item['product_id'], $item['quantity'])) {
                Response::error("Insufficient stock for product: {$item['name']}", 400);
            }
        }

        // Calculate totals
        $subtotal = $cartSummary['subtotal'];
        $discountAmount = 0;
        $shippingCharge = $this->calculateShipping($data['shipping_address']['city']);
        $taxAmount = 0; // Can be calculated based on settings

        // Apply coupon if provided
        if (!empty($data['coupon_code'])) {
            $discountAmount = $this->applyCoupon($data['coupon_code'], $subtotal);
        }

        $totalAmount = $subtotal - $discountAmount + $shippingCharge + $taxAmount;

        // Start transaction
        try {
            $this->orderModel->conn->beginTransaction();

            // Create order
            $orderData = [
                'user_id' => $user['id'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_charge' => $shippingCharge,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'coupon_code' => $data['coupon_code'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_method'] === 'cod' ? 'pending' : 'pending',
                'order_status' => 'pending',
                'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
                'notes' => $data['notes'] ?? null
            ];

            $orderId = $this->orderModel->create($orderData);

            if (!$orderId) {
                throw new Exception('Failed to create order');
            }

            // Add order items
            $orderItems = [];
            foreach ($cartSummary['items'] as $item) {
                $variantDetails = null;
                if ($item['variant_type']) {
                    $variantDetails = $item['variant_type'] . ': ' . $item['variant_value'];
                }

                $orderItems[] = [
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'],
                    'product_name' => $item['name'],
                    'variant_details' => $variantDetails,
                    'quantity' => $item['quantity'],
                    'price' => $item['unit_price'],
                    'subtotal' => $item['subtotal']
                ];

                // Reduce stock
                $this->productModel->updateStock($item['product_id'], -$item['quantity']);
            }

            if (!$this->orderModel->addItems($orderId, $orderItems)) {
                throw new Exception('Failed to add order items');
            }

            // Clear cart
            $this->cartModel->clearCart($user['id']);

            // Commit transaction
            $this->orderModel->conn->commit();

            // Get created order
            $order = $this->orderModel->getById($orderId, $user['id']);

            Response::success($order, 'Order created successfully', 201);

        } catch (Exception $e) {
            $this->orderModel->conn->rollBack();
            Response::serverError('Failed to create order: ' . $e->getMessage());
        }
    }

    /**
     * Get user's orders
     * GET /api/orders
     */
    public function getUserOrders()
    {
        $user = AuthMiddleware::authenticate();

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

        $orders = $this->orderModel->getUserOrders($user['id'], $page, $limit);

        Response::success([
            'orders' => $orders,
            'pagination' => [
                'page' => $page,
                'limit' => $limit
            ]
        ]);
    }

    /**
     * Get order by ID
     * GET /api/orders/{id}
     */
    public function getById($id)
    {
        $user = AuthMiddleware::authenticate();
        $order = $this->orderModel->getById($id, $user['id']);

        if (!$order) {
            Response::notFound('Order not found');
        }

        Response::success($order);
    }

    /**
     * Calculate shipping charge based on city
     * @param string $city
     * @return float
     */
    private function calculateShipping($city)
    {
        // Simple shipping calculation
        // In production, this should query shipping_zones table
        $kathmandu = ['Kathmandu', 'Lalitpur', 'Bhaktapur'];

        if (in_array($city, $kathmandu)) {
            return 100.00;
        }

        return 150.00;
    }

    /**
     * Apply coupon and return discount amount
     * @param string $code
     * @param float $subtotal
     * @return float
     */
    private function applyCoupon($code, $subtotal)
    {
        // Simplified coupon logic
        // In production, query coupons table and validate
        return 0;
    }
}
