<?php
/**
 * Cart Model
 * Handles shopping cart operations
 */

require_once __DIR__ . '/../config/database.php';

class Cart
{

    private $conn;
    private $table = 'cart';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get user's cart items
     * @param int $userId
     * @return array
     */
    public function getCartItems($userId)
    {
        $query = "SELECT c.*, 
                         p.name, p.slug, p.price, p.discount_price, p.stock_quantity,
                         p.images,
                         pv.variant_type, pv.variant_value, pv.price_adjustment
                  FROM " . $this->table . " c
                  INNER JOIN products p ON c.product_id = p.id
                  LEFT JOIN product_variants pv ON c.variant_id = pv.id
                  WHERE c.user_id = :user_id AND p.is_active = 1
                  ORDER BY c.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        $items = $stmt->fetchAll();

        // Calculate prices and parse JSON
        foreach ($items as &$item) {
            $item['images'] = json_decode($item['images'], true) ?? [];
            $item['product_image'] = !empty($item['images']) ? $item['images'][0] : null;
            $item['product_name'] = $item['name'];

            $basePrice = $item['discount_price'] ?? $item['price'];
            $item['unit_price'] = $basePrice + ($item['price_adjustment'] ?? 0);
            $item['subtotal'] = $item['unit_price'] * $item['quantity'];
        }

        return $items;
    }

    /**
     * Add item to cart
     * @param int $userId
     * @param int $productId
     * @param int $quantity
     * @param int|null $variantId
     * @return bool
     */
    public function addItem($userId, $productId, $quantity, $variantId = null)
    {
        // Check if item already exists
        $existing = $this->getItem($userId, $productId, $variantId);

        if ($existing) {
            // Update quantity
            return $this->updateQuantity($existing['id'], $existing['quantity'] + $quantity);
        }

        // Insert new item
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, product_id, variant_id, quantity) 
                  VALUES (:user_id, :product_id, :variant_id, :quantity)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);
        $stmt->bindParam(':variant_id', $variantId);
        $stmt->bindParam(':quantity', $quantity);

        return $stmt->execute();
    }

    /**
     * Get specific cart item
     * @param int $userId
     * @param int $productId
     * @param int|null $variantId
     * @return array|false
     */
    public function getItem($userId, $productId, $variantId = null)
    {
        if ($variantId) {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE user_id = :user_id AND product_id = :product_id AND variant_id = :variant_id 
                      LIMIT 1";
        } else {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE user_id = :user_id AND product_id = :product_id AND variant_id IS NULL 
                      LIMIT 1";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);

        if ($variantId) {
            $stmt->bindParam(':variant_id', $variantId);
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Get cart item by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Update cart item quantity
     * @param int $cartId
     * @param int $quantity
     * @return bool
     */
    public function updateQuantity($cartId, $quantity)
    {
        if ($quantity <= 0) {
            return $this->removeItem($cartId);
        }

        $query = "UPDATE " . $this->table . " SET quantity = :quantity WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':id', $cartId);

        return $stmt->execute();
    }

    /**
     * Remove item from cart
     * @param int $cartId
     * @return bool
     */
    public function removeItem($cartId)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $cartId);

        return $stmt->execute();
    }

    /**
     * Clear user's cart
     * @param int $userId
     * @return bool
     */
    public function clearCart($userId)
    {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);

        return $stmt->execute();
    }

    /**
     * Get cart summary
     * @param int $userId
     * @return array
     */
    public function getCartSummary($userId)
    {
        $items = $this->getCartItems($userId);

        $summary = [
            'items' => $items,
            'item_count' => count($items),
            'total_quantity' => 0,
            'subtotal' => 0
        ];

        foreach ($items as $item) {
            $summary['total_quantity'] += $item['quantity'];
            $summary['subtotal'] += $item['subtotal'];
        }

        // Additional summary fields for frontend
        $summary['shipping_cost'] = ($summary['subtotal'] >= 5000 || $summary['item_count'] == 0) ? 0 : 150;
        $summary['discount'] = 0; // Placeholder for coupons
        $summary['total'] = $summary['subtotal'] + $summary['shipping_cost'] - $summary['discount'];

        return $summary;
    }

    /**
     * Verify cart item belongs to user
     * @param int $cartId
     * @param int $userId
     * @return bool
     */
    public function verifyOwnership($cartId, $userId)
    {
        $query = "SELECT id FROM " . $this->table . " WHERE id = :id AND user_id = :user_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $cartId);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch() !== false;
    }
}
