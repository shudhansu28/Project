<?php
/**
 * Order Model
 * Handles order-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class Order
{

    public $conn;
    private $table = 'orders';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Create new order
     * @param array $data
     * @return int|false Order ID
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (order_number, user_id, subtotal, discount_amount, shipping_charge, tax_amount, 
                   total_amount, coupon_code, payment_method, payment_status, order_status, 
                   shipping_address, billing_address, notes) 
                  VALUES (:order_number, :user_id, :subtotal, :discount_amount, :shipping_charge, 
                          :tax_amount, :total_amount, :coupon_code, :payment_method, :payment_status, 
                          :order_status, :shipping_address, :billing_address, :notes)";

        $stmt = $this->conn->prepare($query);

        $orderNumber = $this->generateOrderNumber();
        $shippingAddress = json_encode($data['shipping_address']);
        $billingAddress = isset($data['billing_address']) ? json_encode($data['billing_address']) : $shippingAddress;

        $stmt->bindParam(':order_number', $orderNumber);
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':subtotal', $data['subtotal']);
        $stmt->bindParam(':discount_amount', $data['discount_amount']);
        $stmt->bindParam(':shipping_charge', $data['shipping_charge']);
        $stmt->bindParam(':tax_amount', $data['tax_amount']);
        $stmt->bindParam(':total_amount', $data['total_amount']);
        $stmt->bindParam(':coupon_code', $data['coupon_code']);
        $stmt->bindParam(':payment_method', $data['payment_method']);
        $stmt->bindParam(':payment_status', $data['payment_status']);
        $stmt->bindParam(':order_status', $data['order_status']);
        $stmt->bindParam(':shipping_address', $shippingAddress);
        $stmt->bindParam(':billing_address', $billingAddress);
        $stmt->bindParam(':notes', $data['notes']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Add order items
     * @param int $orderId
     * @param array $items
     * @return bool
     */
    public function addItems($orderId, $items)
    {
        $query = "INSERT INTO order_items 
                  (order_id, product_id, variant_id, product_name, variant_details, quantity, price, subtotal) 
                  VALUES (:order_id, :product_id, :variant_id, :product_name, :variant_details, :quantity, :price, :subtotal)";

        $stmt = $this->conn->prepare($query);

        foreach ($items as $item) {
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->bindParam(':variant_id', $item['variant_id']);
            $stmt->bindParam(':product_name', $item['product_name']);
            $stmt->bindParam(':variant_details', $item['variant_details']);
            $stmt->bindParam(':quantity', $item['quantity']);
            $stmt->bindParam(':price', $item['price']);
            $stmt->bindParam(':subtotal', $item['subtotal']);

            if (!$stmt->execute()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get order by ID
     * @param int $id
     * @param int|null $userId Optional user ID for ownership check
     * @return array|false
     */
    public function getById($id, $userId = null)
    {
        $query = "SELECT o.*, u.name as user_name, u.email as user_email
                  FROM " . $this->table . " o
                  INNER JOIN users u ON o.user_id = u.id
                  WHERE o.id = :id";

        if ($userId) {
            $query .= " AND o.user_id = :user_id";
        }

        $query .= " LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($userId) {
            $stmt->bindParam(':user_id', $userId);
        }

        $stmt->execute();
        $order = $stmt->fetch();

        if ($order) {
            $order['shipping_address'] = json_decode($order['shipping_address'], true);
            $order['billing_address'] = json_decode($order['billing_address'], true);
            $order['items'] = $this->getOrderItems($id);
        }

        return $order;
    }

    /**
     * Get order items
     * @param int $orderId
     * @return array
     */
    private function getOrderItems($orderId)
    {
        $query = "SELECT * FROM order_items WHERE order_id = :order_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get user orders
     * @param int $userId
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function getUserOrders($userId, $page = 1, $limit = 10)
    {
        $offset = ($page - 1) * $limit;

        $query = "SELECT o.*, 
                         (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                  FROM " . $this->table . " o
                  WHERE o.user_id = :user_id
                  ORDER BY o.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        $orders = $stmt->fetchAll();

        foreach ($orders as &$order) {
            $order['shipping_address'] = json_decode($order['shipping_address'], true);
        }

        return $orders;
    }

    /**
     * Get all orders (admin)
     * @param array $filters
     * @return array
     */
    public function getAll($filters = [])
    {
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 20;
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'o.order_status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['payment_status'])) {
            $where[] = 'o.payment_status = :payment_status';
            $params[':payment_status'] = $filters['payment_status'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $query = "SELECT o.*, u.name as user_name, u.email as user_email,
                         (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                  FROM " . $this->table . " o
                  INNER JOIN users u ON o.user_id = u.id
                  $whereClause
                  ORDER BY o.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Update order status
     * @param int $id
     * @param string $status
     * @param int|null $updatedBy
     * @param string|null $comment
     * @return bool
     */
    public function updateStatus($id, $status, $updatedBy = null, $comment = null)
    {
        // Update order
        $query = "UPDATE " . $this->table . " SET order_status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);

        if (!$stmt->execute()) {
            return false;
        }

        // Add to status history
        $historyQuery = "INSERT INTO order_status_history (order_id, status, comment, created_by) 
                         VALUES (:order_id, :status, :comment, :created_by)";
        $historyStmt = $this->conn->prepare($historyQuery);
        $historyStmt->bindParam(':order_id', $id);
        $historyStmt->bindParam(':status', $status);
        $historyStmt->bindParam(':comment', $comment);
        $historyStmt->bindParam(':created_by', $updatedBy);

        return $historyStmt->execute();
    }

    /**
     * Update payment status
     * @param int $id
     * @param string $status
     * @param string|null $transactionId
     * @return bool
     */
    public function updatePaymentStatus($id, $status, $transactionId = null)
    {
        $orderStatus = ($status === 'paid') ? 'processing' : 'pending';

        $query = "UPDATE " . $this->table . " 
                  SET payment_status = :status, 
                      order_status = :order_status,
                      transaction_id = :transaction_id 
                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':order_status', $orderStatus);
        $stmt->bindParam(':transaction_id', $transactionId);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Generate unique order number
     * @return string
     */
    private function generateOrderNumber()
    {
        $prefix = 'ORD';
        $timestamp = date('Ymd');
        $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

        return $prefix . '-' . $timestamp . '-' . $random;
    }

    /**
     * Get order statistics
     * @return array
     */
    public function getStatistics()
    {
        $query = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                    SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue,
                    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_orders
                  FROM " . $this->table;

        $stmt = $this->conn->query($query);
        return $stmt->fetch();
    }
}
