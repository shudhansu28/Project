<?php
/**
 * Wishlist Model
 * Handles wish list operations
 */

require_once __DIR__ . '/../config/database.php';

class Wishlist
{
    private $conn;
    private $table = 'wishlist';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get user's wishlist items
     */
    public function getItems($userId)
    {
        $query = "SELECT w.*, 
                         p.name, p.slug, p.price, p.discount_price, p.stock_quantity,
                         p.images
                  FROM " . $this->table . " w
                  INNER JOIN products p ON w.product_id = p.id
                  WHERE w.user_id = :user_id AND p.is_active = 1
                  ORDER BY w.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        $items = $stmt->fetchAll();

        foreach ($items as &$item) {
            $item['images'] = json_decode($item['images'], true) ?? [];
            $item['product_image'] = !empty($item['images']) ? $item['images'][0] : null;
            $item['product_name'] = $item['name'];
        }

        return $items;
    }

    /**
     * Add item to wishlist
     */
    public function addItem($userId, $productId)
    {
        // Check if already in wishlist
        if ($this->isInWishlist($userId, $productId)) {
            return true;
        }

        $query = "INSERT INTO " . $this->table . " (user_id, product_id) VALUES (:user_id, :product_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);

        return $stmt->execute();
    }

    /**
     * Remove item from wishlist
     */
    public function removeItem($userId, $productId)
    {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);

        return $stmt->execute();
    }

    /**
     * Clear user's wishlist
     */
    public function clearWishlist($userId)
    {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);

        return $stmt->execute();
    }

    /**
     * Check if product is in user's wishlist
     */
    public function isInWishlist($userId, $productId)
    {
        $query = "SELECT id FROM " . $this->table . " WHERE user_id = :user_id AND product_id = :product_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);
        $stmt->execute();

        return $stmt->fetch() !== false;
    }
}
