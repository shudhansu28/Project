<?php
/**
 * Wishlist Controller
 * Handles user wish list operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Wishlist.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class WishlistController
{
    private $wishlistModel;
    private $productModel;

    public function __construct()
    {
        $this->wishlistModel = new Wishlist();
        $this->productModel = new Product();
    }

    /**
     * Get user's wishlist
     * GET /api/wishlist
     */
    public function getWishlist()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $items = $this->wishlistModel->getItems($user['id']);

            Response::success([
                'items' => $items,
                'count' => count($items)
            ]);
        } catch (Exception $e) {
            Response::serverError('Wishlist fetch error: ' . $e->getMessage());
        }
    }

    /**
     * Add item to wishlist
     * POST /api/wishlist
     */
    public function addToWishlist()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $data = json_decode(file_get_contents('php://input'), true);

            if (!isset($data['product_id'])) {
                Response::error('Product ID is required', 400);
            }

            $productId = (int) $data['product_id'];

            // Check if product exists
            $product = $this->productModel->getById($productId);
            if (!$product) {
                Response::notFound('Product not found');
            }

            if ($this->wishlistModel->addItem($user['id'], $productId)) {
                $items = $this->wishlistModel->getItems($user['id']);
                Response::success(['count' => count($items)], 'Item added to wishlist');
            } else {
                Response::serverError('Failed to add item to wishlist');
            }
        } catch (Exception $e) {
            Response::serverError('Wishlist add error: ' . $e->getMessage());
        }
    }

    /**
     * Remove item from wishlist
     * DELETE /api/wishlist/remove
     */
    public function removeFromWishlist()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $data = json_decode(file_get_contents('php://input'), true);

            if (!isset($data['product_id'])) {
                Response::error('Product ID is required', 400);
            }

            $productId = (int) $data['product_id'];

            if ($this->wishlistModel->removeItem($user['id'], $productId)) {
                $items = $this->wishlistModel->getItems($user['id']);
                Response::success(['count' => count($items)], 'Item removed from wishlist');
            } else {
                Response::serverError('Failed to remove item');
            }
        } catch (Exception $e) {
            Response::serverError('Wishlist remove error: ' . $e->getMessage());
        }
    }

    /**
     * Clear user's wishlist
     * DELETE /api/wishlist/clear
     */
    public function clearWishlist()
    {
        try {
            $user = AuthMiddleware::authenticate();

            if ($this->wishlistModel->clearWishlist($user['id'])) {
                Response::success(null, 'Wishlist cleared');
            } else {
                Response::serverError('Failed to clear wishlist');
            }
        } catch (Exception $e) {
            Response::serverError('Wishlist clear error: ' . $e->getMessage());
        }
    }

    /**
     * Check if product is in wishlist
     * GET /api/wishlist/check?product_id=X
     */
    public function checkStatus()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $productId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;

            if (!$productId) {
                Response::error('Product ID is required', 400);
            }

            $isInWishlist = $this->wishlistModel->isInWishlist($user['id'], $productId);
            Response::success(['is_in_wishlist' => $isInWishlist]);
        } catch (Exception $e) {
            Response::serverError('Wishlist check error: ' . $e->getMessage());
        }
    }
}
