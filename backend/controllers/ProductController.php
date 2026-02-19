<?php
/**
 * Product Controller
 * Handles product-related API endpoints
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class ProductController
{

    private $productModel;
    private $categoryModel;
    private $validator;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->validator = new Validator();
    }

    /**
     * Get all products with filters
     * GET /api/products
     */
    public function getAll()
    {
        $filters = [
            'page' => isset($_GET['page']) ? (int) $_GET['page'] : 1,
            'limit' => isset($_GET['limit']) ? (int) $_GET['limit'] : ITEMS_PER_PAGE,
            'category' => $_GET['category'] ?? null,
            'brand' => $_GET['brand'] ?? null,
            'min_price' => isset($_GET['min_price']) ? (float) $_GET['min_price'] : null,
            'max_price' => isset($_GET['max_price']) ? (float) $_GET['max_price'] : null,
            'sort' => $_GET['sort'] ?? 'newest',
            'is_featured' => isset($_GET['featured']) ? (bool) $_GET['featured'] : null,
            'search' => $_GET['q'] ?? $_GET['search'] ?? null
        ];

        $products = $this->productModel->getAll($filters);
        $total = $this->productModel->getTotalCount($filters);

        Response::success([
            'products' => $products,
            'pagination' => [
                'current_page' => $filters['page'],
                'per_page' => $filters['limit'],
                'total' => $total,
                'total_pages' => ceil($total / $filters['limit'])
            ]
        ]);
    }

    /**
     * Get product by ID
     * GET /api/products/{id}
     */
    public function getById($id)
    {
        $product = $this->productModel->getById($id);

        if (!$product) {
            Response::notFound('Product not found');
        }

        // Get related products
        $related = $this->productModel->getRelated($id, 4);

        Response::success([
            'product' => $product,
            'related_products' => $related
        ]);
    }

    /**
     * Search products
     * GET /api/products/search?q=query
     */
    public function search()
    {
        $searchQuery = $_GET['q'] ?? $_GET['search'] ?? '';

        if (empty($searchQuery)) {
            Response::error('Search query required', 400);
        }

        // Use getAll logic to provide consistent pagination and filtering
        $this->getAll();
    }

    /**
     * Get featured products
     * GET /api/products/featured
     */
    public function getFeatured()
    {
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 8;

        $products = $this->productModel->getAll([
            'is_featured' => 1,
            'limit' => $limit,
            'page' => 1
        ]);

        Response::success($products);
    }

    /**
     * Create product (Admin only)
     * POST /api/products
     */
    public function create()
    {
        $user = AuthMiddleware::requireAdmin();
        $data = json_decode(file_get_contents('php://input'), true);

        // Validation
        $rules = [
            'name' => 'required|min:2|max:255',
            'price' => 'required|numeric',
            'category_id' => 'required|integer',
            'stock_quantity' => 'required|integer'
        ];

        if (!$this->validator->validate($data, $rules)) {
            Response::validationError($this->validator->getErrors());
        }

        // Generate slug
        $slug = Validator::generateSlug($data['name']);

        // Check if slug exists
        $existingProduct = $this->productModel->getBySlug($slug);
        if ($existingProduct) {
            $slug = $slug . '-' . time();
        }

        $productData = [
            'name' => Validator::sanitizeString($data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'price' => $data['price'],
            'discount_price' => $data['discount_price'] ?? null,
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'stock_quantity' => $data['stock_quantity'],
            'sku' => $data['sku'] ?? 'SKU-' . time(),
            'weight' => $data['weight'] ?? null,
            'dimensions' => $data['dimensions'] ?? null,
            'images' => $data['images'] ?? [],
            'specifications' => $data['specifications'] ?? [],
            'is_featured' => $data['is_featured'] ?? 0,
            'is_active' => $data['is_active'] ?? 1
        ];

        $productId = $this->productModel->create($productData);

        if ($productId) {
            $product = $this->productModel->getById($productId);
            Response::success($product, 'Product created successfully', 201);
        } else {
            Response::serverError('Failed to create product');
        }
    }

    /**
     * Update product (Admin only)
     * PUT /api/products/{id}
     */
    public function update($id)
    {
        try {
            $user = AuthMiddleware::authenticate();
            if ($user['role'] !== 'admin') {
                Response::error('Unauthorized', 403);
            }

            $data = json_decode(file_get_contents('php://input'), true);

            // Check if product exists
            $product = $this->productModel->getById($id);
            if (!$product) {
                Response::notFound('Product not found');
            }

            // Validation
            $rules = [];
            if (isset($data['name'])) {
                $rules['name'] = 'min:2|max:255';
            }
            if (isset($data['price'])) {
                $rules['price'] = 'numeric';
            }

            if (!empty($rules) && !$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            // Update slug if name changed
            if (isset($data['name']) && $data['name'] !== $product['name']) {
                $data['slug'] = Validator::generateSlug($data['name']);
            }

            if ($this->productModel->update($id, $data)) {
                $updatedProduct = $this->productModel->getById($id);
                Response::success($updatedProduct, 'Product updated successfully');
            } else {
                Response::serverError('Failed to update product');
            }
        } catch (Exception $e) {
            Response::serverError('Product update error: ' . $e->getMessage());
        }
    }

    /**
     * Delete product (Admin only)
     * DELETE /api/products/{id}
     */
    public function delete($id)
    {
        try {
            $user = AuthMiddleware::authenticate();
            if ($user['role'] !== 'admin') {
                Response::error('Unauthorized', 403);
            }

            if ($this->productModel->delete($id)) {
                Response::success(null, 'Product deleted successfully');
            } else {
                Response::serverError('Failed to delete product');
            }
        } catch (Exception $e) {
            Response::serverError('Product deletion error: ' . $e->getMessage());
        }
    }

    /**
     * Get all categories
     * GET /api/categories
     */
    public function getCategories()
    {
        $categories = $this->categoryModel->getAll();
        Response::success($categories);
    }

    /**
     * Get parent categories
     * GET /api/categories/parents
     */
    public function getParentCategories()
    {
        $categories = $this->categoryModel->getParentCategories();
        Response::success($categories);
    }
}
