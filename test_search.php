<?php
require_once __DIR__ . '/backend/config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $searchQuery = 'test';
    $limit = 12;
    $offset = 0;

    $query = "SELECT p.*, 
                     c.name as category_name, c.slug as category_slug,
                     b.name as brand_name, b.slug as brand_slug,
                     (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
                     (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND is_approved = 1) as review_count
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN brands b ON p.brand_id = b.id
              WHERE p.is_active = 1 
              AND (MATCH(p.name, p.description, p.short_description) AGAINST(:search IN NATURAL LANGUAGE MODE)
                   OR p.name LIKE :search_like
                   OR p.description LIKE :search_like)
              ORDER BY p.views DESC
              LIMIT :limit OFFSET :offset";

    $stmt = $conn->prepare($query);
    $stmt->bindValue(':search', $searchQuery);
    $stmt->bindValue(':search_like', '%' . $searchQuery . '%');
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);

    echo "Executing query...\n";
    $stmt->execute();
    $results = $stmt->fetchAll();

    echo "Query successful. Found " . count($results) . " results.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
