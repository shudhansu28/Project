<?php
/**
 * Category Model
 * Handles category-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class Category
{

    private $conn;
    private $table = 'categories';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get all categories
     * @param bool $activeOnly
     * @return array
     */
    public function getAll($activeOnly = true)
    {
        $where = $activeOnly ? 'WHERE c.is_active = 1' : '';

        $query = "SELECT c.*,
                         (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count,
                         pc.name as parent_name
                  FROM " . $this->table . " c
                  LEFT JOIN " . $this->table . " pc ON c.parent_id = pc.id
                  $where
                  ORDER BY c.display_order ASC, c.name ASC";

        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    /**
     * Get category by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id)
    {
        $query = "SELECT c.*,
                         (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count,
                         pc.name as parent_name
                  FROM " . $this->table . " c
                  LEFT JOIN " . $this->table . " pc ON c.parent_id = pc.id
                  WHERE c.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Get category by slug
     * @param string $slug
     * @return array|false
     */
    public function getBySlug($slug)
    {
        $query = "SELECT c.*,
                         (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count
                  FROM " . $this->table . " c
                  WHERE c.slug = :slug AND c.is_active = 1
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':slug', $slug);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Get parent categories (no parent_id)
     * @return array
     */
    public function getParentCategories()
    {
        $query = "SELECT c.*,
                         (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count
                  FROM " . $this->table . " c
                  WHERE c.parent_id IS NULL AND c.is_active = 1
                  ORDER BY c.display_order ASC, c.name ASC";

        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    /**
     * Get subcategories of a parent
     * @param int $parentId
     * @return array
     */
    public function getSubcategories($parentId)
    {
        $query = "SELECT c.*,
                         (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count
                  FROM " . $this->table . " c
                  WHERE c.parent_id = :parent_id AND c.is_active = 1
                  ORDER BY c.display_order ASC, c.name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':parent_id', $parentId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Create category
     * @param array $data
     * @return int|false
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (name, slug, parent_id, image, description, display_order, is_active) 
                  VALUES (:name, :slug, :parent_id, :image, :description, :display_order, :is_active)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':slug', $data['slug']);
        $stmt->bindParam(':parent_id', $data['parent_id']);
        $stmt->bindParam(':image', $data['image']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':display_order', $data['display_order']);
        $stmt->bindParam(':is_active', $data['is_active']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Update category
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        $allowedFields = ['name', 'slug', 'parent_id', 'image', 'description', 'display_order', 'is_active'];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($fields)) {
            return false;
        }

        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($params);
    }

    /**
     * Delete category
     * @param int $id
     * @return bool
     */
    public function delete($id)
    {
        // Check if category has products
        $query = "SELECT COUNT(*) as count FROM products WHERE category_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch();

        if ($result['count'] > 0) {
            return false; // Cannot delete category with products
        }

        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }
}
