<?php
/**
 * API Router
 * Main entry point for backend API
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load configuration
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/middleware/CorsMiddleware.php';
require_once __DIR__ . '/utils/Response.php';

// Handle CORS
CorsMiddleware::handle();

// Set JSON header
header('Content-Type: application/json');

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove base path if exists
$basePath = '/E-commerce1/backend';
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}

// Handle non-htaccess environments where index.php is in the URL
if (strpos($path, '/index.php') === 0) {
    $path = substr($path, 10);
}

// If path is empty, make it a slash
if (empty($path)) {
    $path = '/';
}

// Remove trailing slash
$path = rtrim($path, '/');
if (empty($path))
    $path = '/';

// Route the request
try {
    // Authentication routes
    if (strpos($path, '/api/auth') === 0) {
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();

        switch ($path) {
            case '/api/auth/register':
                if ($method === 'POST') {
                    $controller->register();
                }
                break;

            case '/api/auth/login':
                if ($method === 'POST') {
                    $controller->login();
                }
                break;

            case '/api/auth/me':
                if ($method === 'GET') {
                    $controller->me();
                }
                break;

            case '/api/auth/profile':
                if ($method === 'PUT') {
                    $controller->updateProfile();
                }
                break;

            case '/api/auth/change-password':
                if ($method === 'POST') {
                    $controller->changePassword();
                }
                break;

            case '/api/auth/forgot-password':
                if ($method === 'POST') {
                    $controller->forgotPassword();
                }
                break;

            case '/api/auth/reset-password':
                if ($method === 'POST') {
                    $controller->resetPassword();
                }
                break;

            case '/api/auth/verify-email':
                if ($method === 'GET') {
                    $controller->verifyEmail();
                }
                break;

            case '/api/auth/logout':
                if ($method === 'POST') {
                    $controller->logout();
                }
                break;

            default:
                Response::notFound('Auth endpoint not found');
        }
    }

    // Product routes
    elseif (strpos($path, '/api/products') === 0) {
        require_once __DIR__ . '/controllers/ProductController.php';
        $controller = new ProductController();

        // Extract product ID if exists
        $matches = [];
        if (preg_match('#^/api/products/(\d+)$#', $path, $matches)) {
            $productId = $matches[1];

            switch ($method) {
                case 'GET':
                    $controller->getById($productId);
                    break;
                case 'PUT':
                    $controller->update($productId);
                    break;
                case 'DELETE':
                    $controller->delete($productId);
                    break;
                default:
                    Response::error('Method not allowed', 405);
            }
        } elseif ($path === '/api/products') {
            switch ($method) {
                case 'GET':
                    $controller->getAll();
                    break;
                case 'POST':
                    $controller->create();
                    break;
                default:
                    Response::error('Method not allowed', 405);
            }
        } elseif ($path === '/api/products/categories') {
            if ($method === 'GET') {
                $controller->getCategories();
            }
        } elseif ($path === '/api/products/featured') {
            if ($method === 'GET') {
                $controller->getFeatured();
            }
        } elseif ($path === '/api/products/search') {
            if ($method === 'GET') {
                $controller->search();
            }
        } else {
            Response::notFound('Product endpoint not found');
        }
    }

    // Cart routes
    elseif (strpos($path, '/api/cart') === 0) {
        require_once __DIR__ . '/controllers/CartController.php';
        $controller = new CartController();

        switch ($path) {
            case '/api/cart':
                if ($method === 'GET') {
                    $controller->getCart();
                } elseif ($method === 'POST') {
                    $controller->addToCart();
                }
                break;

            case '/api/cart/update':
                if ($method === 'PUT') {
                    $controller->updateQuantity();
                }
                break;

            case '/api/cart/remove':
                if ($method === 'DELETE') {
                    $controller->removeItem();
                }
                break;

            case '/api/cart/clear':
                if ($method === 'DELETE') {
                    $controller->clearCart();
                }
                break;

            default:
                Response::notFound('Cart endpoint not found');
        }
    }

    // Wishlist routes
    elseif (strpos($path, '/api/wishlist') === 0) {
        require_once __DIR__ . '/controllers/WishlistController.php';
        $controller = new WishlistController();

        switch ($path) {
            case '/api/wishlist':
                if ($method === 'GET') {
                    $controller->getWishlist();
                } elseif ($method === 'POST') {
                    $controller->addToWishlist();
                }
                break;

            case '/api/wishlist/remove':
                if ($method === 'DELETE') {
                    $controller->removeFromWishlist();
                }
                break;

            case '/api/wishlist/clear':
                if ($method === 'DELETE') {
                    $controller->clearWishlist();
                }
                break;

            case '/api/wishlist/check':
                if ($method === 'GET') {
                    $controller->checkStatus();
                }
                break;

            default:
                Response::notFound('Wishlist endpoint not found');
        }
    }

    // Order routes
    elseif (strpos($path, '/api/orders') === 0) {
        require_once __DIR__ . '/controllers/OrderController.php';
        $controller = new OrderController();

        $matches = [];
        if (preg_match('#^/api/orders/(\d+)$#', $path, $matches)) {
            $orderId = $matches[1];

            if ($method === 'GET') {
                $controller->getById($orderId);
            }
        } elseif ($path === '/api/orders') {
            switch ($method) {
                case 'GET':
                    $controller->getUserOrders();
                    break;
                case 'POST':
                    $controller->create();
                    break;
            }
        } else {
            Response::notFound('Order endpoint not found');
        }
    }

    // eSewa routes
    elseif (strpos($path, '/api/esewa') === 0) {
        require_once __DIR__ . '/controllers/EsewaController.php';
        $controller = new EsewaController();

        switch ($path) {
            case '/api/esewa/initiate':
                if ($method === 'POST') {
                    $controller->initiate();
                }
                break;
            case '/api/esewa/verify':
                if ($method === 'GET') {
                    $controller->verify();
                }
                break;
            default:
                Response::notFound('eSewa endpoint not found');
        }
    }

    // Test Payment routes
    elseif (strpos($path, '/api/test-payment') === 0) {
        require_once __DIR__ . '/controllers/TestPaymentController.php';
        $controller = new TestPaymentController();

        switch ($path) {
            case '/api/test-payment/initiate':
                if ($method === 'POST') {
                    $controller->initiate();
                }
                break;
            case '/api/test-payment/process':
                if ($method === 'POST') {
                    $controller->process();
                }
                break;
            default:
                Response::notFound('Test payment endpoint not found');
        }
    }

    // Admin routes
    elseif (strpos($path, '/api/admin') === 0) {
        require_once __DIR__ . '/controllers/AdminController.php';
        $controller = new AdminController();

        switch ($path) {
            case '/api/admin/dashboard':
                if ($method === 'GET') {
                    $controller->getDashboardStats();
                }
                break;

            case '/api/admin/users':
                if ($method === 'GET') {
                    $controller->getAllUsers();
                }
                break;

            default:
                // Handle dynamic routes
                $matches = [];
                if (preg_match('#^/api/admin/orders/(\d+)$#', $path, $matches)) {
                    $orderId = $matches[1];
                    if ($method === 'GET') {
                        $controller->getOrderDetails($orderId);
                    } elseif ($method === 'PUT') {
                        // Assuming updateOrderStatus might be moved to use ID in URL properly or kept as is
                        // For now, let's keep status update as a specific action if it was separate, but wait,
                        // updateOrderStatus in AdminController is `updateOrderStatus($id)`. 
                        // The original index.php didn't seem to have a route for updateOrderStatus in the switch case!
                        // Let's check AdminController again. It has updateOrderStatus($id).
                        // Let's see if I missed it in the view_file output of index.php.
                        // I did not see it. It might be missing!
                    }
                } elseif (preg_match('#^/api/admin/orders/(\d+)/status$#', $path, $matches)) {
                    $orderId = $matches[1];
                    if ($method === 'PUT') {
                        $controller->updateOrderStatus($orderId);
                    }
                } elseif (preg_match('#^/api/admin/users/(\d+)/toggle-active$#', $path, $matches)) {
                    $userId = $matches[1];
                    if ($method === 'PUT') {
                        $controller->toggleUserActive($userId);
                    }
                } elseif ($path === '/api/admin/orders') {
                    if ($method === 'GET') {
                        $controller->getAllOrders();
                    }
                } else {
                    Response::notFound('Admin endpoint not found');
                }
        }
    }

    // Health check
    elseif ($path === '/api/health' || $path === '/api') {
        Response::success([
            'status' => 'ok',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0'
        ], 'API is running');
    }

    // Route not found
    else {
        Response::notFound('Endpoint not found');
    }

} catch (Exception $e) {
    if (APP_DEBUG) {
        Response::serverError($e->getMessage());
    } else {
        Response::serverError('An error occurred');
    }
}
