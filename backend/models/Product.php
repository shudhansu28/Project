<?php
/**
 * Product Model
 * Handles product-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class Product
{

    private $conn;
    private $table = 'products';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get all products with filters and pagination
     * @param array $filters
     * @return array
     */
    public function getAll($filters = [])
    {
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $where = ['p.is_active = 1'];
        $params = [];

        // Category filter
        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :category';
            $params[':category'] = $filters['category'];
        }

        // Brand filter
        if (!empty($filters['brand'])) {
            $where[] = 'b.slug = :brand';
            $params[':brand'] = $filters['brand'];
        }

        // Price range filter
        if (isset($filters['min_price'])) {
            $where[] = 'p.price >= :min_price';
            $params[':min_price'] = $filters['min_price'];
        }

        if (isset($filters['max_price'])) {
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = $filters['max_price'];
        }

        // Featured filter
        if (isset($filters['is_featured'])) {
            $where[] = 'p.is_featured = :is_featured';
            $params[':is_featured'] = $filters['is_featured'];
        }

        // Search filter
        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :search OR p.description LIKE :search OR p.short_description LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        // Build WHERE clause
        $whereClause = implode(' AND ', $where);

        // Sorting
        $orderBy = 'p.created_at DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_asc':
                    $orderBy = 'p.price ASC';
                    break;
                case 'price_desc':
                    $orderBy = 'p.price DESC';
                    break;
                case 'newest':
                    $orderBy = 'p.created_at DESC';
                    break;
                case 'popular':
                    $orderBy = 'p.views DESC';
                    break;
                case 'name':
                    $orderBy = 'p.name ASC';
                    break;
            }
        }

        $query = "SELECT p.*, 
                         c.name as category_name, c.slug as category_slug,
                         b.name as brand_name, b.slug as brand_slug,
                         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND is_approved = 1) as review_count
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN brands b ON p.brand_id = b.id
                  WHERE $whereClause
                  ORDER BY $orderBy
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);

        $stmt->execute();
        $products = $stmt->fetchAll();

        // Parse JSON fields
        foreach ($products as &$product) {
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['specifications'] = json_decode($product['specifications'], true) ?? [];
            $product['avg_rating'] = $product['avg_rating'] ? round($product['avg_rating'], 1) : null;
        }

        return $products;
    }

    /**
     * Get total product count with filters
     * @param array $filters
     * @return int
     */
    public function getTotalCount($filters = [])
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :category';
            $params[':category'] = $filters['category'];
        }

        if (!empty($filters['brand'])) {
            $where[] = 'b.slug = :brand';
            $params[':brand'] = $filters['brand'];
        }

        if (isset($filters['min_price'])) {
            $where[] = 'p.price >= :min_price';
            $params[':min_price'] = $filters['min_price'];
        }

        if (isset($filters['max_price'])) {
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = $filters['max_price'];
        }

        // Search filter
        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :search OR p.description LIKE :search OR p.short_description LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN brands b ON p.brand_id = b.id
                  WHERE $whereClause";

        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return $result['total'];
    }

    /**
     * Get product by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id)
    {
        $query = "SELECT p.*, 
                         c.name as category_name, c.slug as category_slug,
                         b.name as brand_name, b.slug as brand_slug,
                         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND is_approved = 1) as review_count
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN brands b ON p.brand_id = b.id
                  WHERE p.id = :id AND p.is_active = 1
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        $product = $stmt->fetch();

        if ($product) {
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['specifications'] = json_decode($product['specifications'], true) ?? [];
            $product['avg_rating'] = $product['avg_rating'] ? round($product['avg_rating'], 1) : null;

            // Increment view count
            $this->incrementViews($id);
        }

        return $product;
    }

    /**
     * Get product by slug
     * @param string $slug
     * @return array|false
     */
    public function getBySlug($slug)
    {
        $query = "SELECT p.*, 
                         c.name as category_name, c.slug as category_slug,
                         b.name as brand_name, b.slug as brand_slug,
                         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND is_approved = 1) as review_count
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN brands b ON p.brand_id = b.id
                  WHERE p.slug = :slug AND p.is_active = 1
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':slug', $slug);
        $stmt->execute();

        $product = $stmt->fetch();

        if ($product) {
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['specifications'] = json_decode($product['specifications'], true) ?? [];
            $product['avg_rating'] = $product['avg_rating'] ? round($product['avg_rating'], 1) : null;
        }

        return $product;
    }

    /**
     * Search products
     * @param string $query
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function search($searchQuery, $page = 1, $limit = 12)
    {
        $offset = ($page - 1) * $limit;

        $query = "SELECT p.*, 
                         c.name as category_name, c.slug as category_slug,
                         b.name as brand_name, b.slug as brand_slug,
                         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND is_approved = 1) as review_count
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN brands b ON p.brand_id = b.id
                  WHERE p.is_active = 1 
                  AND (p.name LIKE :search_like
                       OR p.description LIKE :search_like
                       OR p.short_description LIKE :search_like)
                  ORDER BY p.views DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        // $stmt->bindValue(':search', $searchQuery); // Removed as we use LIKE only now
        $stmt->bindValue(':search_like', '%' . $searchQuery . '%');
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['specifications'] = json_decode($product['specifications'], true) ?? [];
            $product['avg_rating'] = $product['avg_rating'] ? round($product['avg_rating'], 1) : null;
        }

        return $products;
    }

    /**
     * Create new product
     * @param array $data
     * @return int|false
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (name, slug, description, short_description, price, discount_price, 
                   category_id, brand_id, stock_quantity, sku, weight, dimensions,
                   images, specifications, is_featured, is_active) 
                  VALUES (:name, :slug, :description, :short_description, :price, :discount_price,
                          :category_id, :brand_id, :stock_quantity, :sku, :weight, :dimensions,
                          :images, :specifications, :is_featured, :is_active)";

        $stmt = $this->conn->prepare($query);

        $images = isset($data['images']) ? json_encode($data['images']) : json_encode([]);
        $specifications = isset($data['specifications']) ? json_encode($data['specifications']) : json_encode([]);

        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':slug', $data['slug']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':short_description', $data['short_description']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':discount_price', $data['discount_price']);
        $stmt->bindParam(':category_id', $data['category_id']);
        $stmt->bindParam(':brand_id', $data['brand_id']);
        $stmt->bindParam(':stock_quantity', $data['stock_quantity']);
        $stmt->bindParam(':sku', $data['sku']);
        $stmt->bindParam(':weight', $data['weight']);
        $stmt->bindParam(':dimensions', $data['dimensions']);
        $stmt->bindParam(':images', $images);
        $stmt->bindParam(':specifications', $specifications);
        $stmt->bindParam(':is_featured', $data['is_featured']);
        $stmt->bindParam(':is_active', $data['is_active']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Update product
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        $allowedFields = [
            'name',
            'slug',
            'description',
            'short_description',
            'price',
            'discount_price',
            'category_id',
            'brand_id',
            'stock_quantity',
            'sku',
            'weight',
            'dimensions',
            'is_featured',
            'is_active'
        ];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        // Handle JSON fields
        if (isset($data['images'])) {
            $fields[] = "images = :images";
            $params[':images'] = json_encode($data['images']);
        }

        if (isset($data['specifications'])) {
            $fields[] = "specifications = :specifications";
            $params[':specifications'] = json_encode($data['specifications']);
        }

        if (empty($fields)) {
            return false;
        }

        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($params);
    }

    /**
     * Delete product (soft delete)
     * @param int $id
     * @return bool
     */
    public function delete($id)
    {
        $query = "UPDATE " . $this->table . " SET is_active = 0 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Increment product views
     * @param int $id
     */
    private function incrementViews($id)
    {
        $query = "UPDATE " . $this->table . " SET views = views + 1 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    }

    /**
     * Get related products
     * @param int $productId
     * @param int $limit
     * @return array
     */
    public function getRelated($productId, $limit = 4)
    {
        $query = "SELECT p.*, 
                         c.name as category_name,
                         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.id != :product_id 
                  AND p.category_id = (SELECT category_id FROM products WHERE id = :product_id2)
                  AND p.is_active = 1
                  ORDER BY RAND()
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':product_id2', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['avg_rating'] = $product['avg_rating'] ? round($product['avg_rating'], 1) : null;
        }

        return $products;
    }

    /**
     * Update stock quantity
     * @param int $id
     * @param int $quantity
     * @return bool
     */
    public function updateStock($id, $quantity)
    {
        $query = "UPDATE " . $this->table . " SET stock_quantity = stock_quantity + :quantity WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Check if product has sufficient stock
     * @param int $id
     * @param int $quantity
     * @return bool
     */
    public function hasStock($id, $quantity)
    {
        $query = "SELECT stock_quantity FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        $product = $stmt->fetch();
        return $product && $product['stock_quantity'] >= $quantity;
    }
}
