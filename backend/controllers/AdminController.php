<?php
/**
 * Admin Controller
 * Handles admin-specific operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AdminController
{

    private $orderModel;
    private $userModel;
    private $productModel;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->userModel = new User();
        $this->productModel = new Product();
    }

    /**
     * Get dashboard statistics
     * GET /api/admin/dashboard
     */
    public function getDashboardStats()
    {
        $admin = AuthMiddleware::requireAdmin();

        $orderStats = $this->orderModel->getStatistics();
        $totalUsers = $this->userModel->getTotalCount();
        $totalProducts = $this->productModel->getTotalCount([]);

        $stats = [
            'orders' => [
                'total' => $orderStats['total_orders'],
                'pending' => $orderStats['pending_orders'],
                'delivered' => $orderStats['delivered_orders'],
                'today' => $orderStats['today_orders']
            ],
            'revenue' => [
                'total' => $orderStats['total_revenue']
            ],
            'users' => [
                'total' => $totalUsers
            ],
            'products' => [
                'total' => $totalProducts
            ]
        ];

        Response::success($stats);
    }

    /**
     * Get all orders
     * GET /api/admin/orders
     */
    public function getAllOrders()
    {
        $admin = AuthMiddleware::requireAdmin();

        $filters = [
            'page' => isset($_GET['page']) ? (int) $_GET['page'] : 1,
            'limit' => isset($_GET['limit']) ? (int) $_GET['limit'] : 20,
            'status' => $_GET['status'] ?? null,
            'payment_status' => $_GET['payment_status'] ?? null
        ];

        $orders = $this->orderModel->getAll($filters);

        Response::success($orders);
    }

    /**
     * Get order details
     * GET /api/admin/orders/{id}
     */
    public function getOrderDetails($id)
    {
        $admin = AuthMiddleware::requireAdmin();

        $order = $this->orderModel->getById($id);

        if (!$order) {
            Response::notFound('Order not found');
        }

        Response::success($order);
    }

    /**
     * Update order status
     * PUT /api/admin/orders/{id}/status
     */
    public function updateOrderStatus($id)
    {
        $admin = AuthMiddleware::requireAdmin();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['status'])) {
            Response::error('Status is required', 400);
        }

        $validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
        if (!in_array($data['status'], $validStatuses)) {
            Response::error('Invalid status', 400);
        }

        $comment = $data['comment'] ?? null;

        if ($this->orderModel->updateStatus($id, $data['status'], $admin['id'], $comment)) {
            $order = $this->orderModel->getById($id);
            Response::success($order, 'Order status updated');
        } else {
            Response::serverError('Failed to update order status');
        }
    }

    /**
     * Get all users
     * GET /api/admin/users
     */
    public function getAllUsers()
    {
        $admin = AuthMiddleware::requireAdmin();

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;

        $users = $this->userModel->getAll($page, $limit);
        $total = $this->userModel->getTotalCount();

        Response::success([
            'users' => $users,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }

    /**
     * Toggle user active status
     * PUT /api/admin/users/{id}/toggle-active
     */
    public function toggleUserActive($id)
    {
        $admin = AuthMiddleware::requireAdmin();

        if ($this->userModel->toggleActive($id)) {
            $user = $this->userModel->findById($id);
            Response::success($user, 'User status updated');
        } else {
            Response::serverError('Failed to update user status');
        }
    }
}
