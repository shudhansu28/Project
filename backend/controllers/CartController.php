<?php
/**
 * Cart Controller
 * Handles shopping cart operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class CartController
{

    private $cartModel;
    private $productModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->productModel = new Product();
    }

    /**
     * Get user's cart
     * GET /api/cart
     */
    public function getCart()
    {
        $user = AuthMiddleware::authenticate();
        $cart = $this->cartModel->getCartSummary($user['id']);

        Response::success($cart);
    }

    /**
     * Add item to cart
     * POST /api/cart
     */
    public function addToCart()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $data = json_decode(file_get_contents('php://input'), true);

            if (!isset($data['product_id']) || !isset($data['quantity'])) {
                Response::error('Product ID and quantity are required', 400);
            }

            $productId = (int) $data['product_id'];
            $quantity = (int) $data['quantity'];
            $variantId = isset($data['variant_id']) && $data['variant_id'] !== '' ? (int) $data['variant_id'] : null;

            if ($quantity <= 0) {
                Response::error('Quantity must be greater than 0', 400);
            }

            // Check if product exists and is active
            $product = $this->productModel->getById($productId);
            if (!$product) {
                Response::notFound('Product not found or inactive');
            }

            // Check if item already exists to calculate total quantity
            $existingItem = $this->cartModel->getItem($user['id'], $productId, $variantId);
            $currentQty = $existingItem ? $existingItem['quantity'] : 0;
            $totalQty = $currentQty + $quantity;

            // Check stock availability
            if (!$this->productModel->hasStock($productId, $totalQty)) {
                Response::error('Insufficient stock (' . ($product['stock_quantity'] ?? 0) . ' available)', 400);
            }

            // Add to cart
            if ($this->cartModel->addItem($user['id'], $productId, $quantity, $variantId)) {
                $cart = $this->cartModel->getCartSummary($user['id']);
                Response::success($cart, 'Item added to cart');
            } else {
                Response::serverError('Failed to add item to cart: database error');
            }
        } catch (Exception $e) {
            Response::serverError('Cart Error: ' . $e->getMessage());
        }
    }

    /**
     * Update cart item quantity
     * PUT /api/cart/update
     */
    public function updateQuantity()
    {
        $user = AuthMiddleware::authenticate();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['cart_id']) || !isset($data['quantity'])) {
            Response::error('Cart ID and quantity are required', 400);
        }

        $cartId = (int) $data['cart_id'];
        $quantity = (int) $data['quantity'];

        // Verify ownership
        $cartItem = $this->cartModel->getById($cartId);
        if (!$cartItem || $cartItem['user_id'] != $user['id']) {
            Response::forbidden('Access denied');
        }

        // Check stock availability if increasing quantity
        // (Actually check always to be safe, or at least if quantity > 0)
        if ($quantity > 0) {
            if (!$this->productModel->hasStock($cartItem['product_id'], $quantity)) {
                $product = $this->productModel->getById($cartItem['product_id']);
                Response::error('Insufficient stock (' . ($product['stock_quantity'] ?? 0) . ' available)', 400);
            }
        }

        // Update quantity
        if ($this->cartModel->updateQuantity($cartId, $quantity)) {
            $cart = $this->cartModel->getCartSummary($user['id']);
            Response::success($cart, 'Cart updated');
        } else {
            Response::serverError('Failed to update cart');
        }
    }

    /**
     * Remove item from cart
     * DELETE /api/cart/remove
     */
    public function removeItem()
    {
        $user = AuthMiddleware::authenticate();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['cart_id'])) {
            Response::error('Cart ID is required', 400);
        }

        $cartId = (int) $data['cart_id'];

        // Verify ownership
        if (!$this->cartModel->verifyOwnership($cartId, $user['id'])) {
            Response::forbidden('Access denied');
        }

        // Remove item
        if ($this->cartModel->removeItem($cartId)) {
            $cart = $this->cartModel->getCartSummary($user['id']);
            Response::success($cart, 'Item removed from cart');
        } else {
            Response::serverError('Failed to remove item');
        }
    }

    /**
     * Clear cart
     * DELETE /api/cart/clear
     */
    public function clearCart()
    {
        $user = AuthMiddleware::authenticate();

        if ($this->cartModel->clearCart($user['id'])) {
            Response::success(null, 'Cart cleared');
        } else {
            Response::serverError('Failed to clear cart');
        }
    }
}
