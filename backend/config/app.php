<?php
/**
 * Application Configuration
 */

// Environment
define('APP_ENV', 'development'); // development, production
define('APP_DEBUG', true);
define('APP_URL', 'http://localhost:8080/E-commerce1');
define('API_URL', APP_URL . '/backend');

// Timezone
date_default_timezone_set('Asia/Kathmandu');

// Security
define('JWT_SECRET', 'your-secret-key-change-this-in-production'); // Change in production!
define('JWT_EXPIRY', 604800); // 7 days in seconds
define('PASSWORD_RESET_EXPIRY', 3600); // 1 hour

// File Upload
define('UPLOAD_DIR', dirname(__DIR__, 2) . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Pagination
define('ITEMS_PER_PAGE', 12);

// Email Configuration (for PHPMailer)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@ecommerce.com');
define('SMTP_FROM_NAME', 'E-Commerce Store');

// Payment Gateway Keys (use sandbox keys for testing)
define('STRIPE_PUBLIC_KEY', 'pk_test_...');
define('STRIPE_SECRET_KEY', 'sk_test_...');
define('ESEWA_MERCHANT_ID', 'EPAYTEST'); // Official eSewa sandbox merchant ID
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q'); // Official eSewa sandbox secret key

// ── eSewa URLs ────────────────────────────────────────────────────────────────
// DEV:  Use local mock to avoid "insufficient balance" on eSewa's sandbox server.
// PROD: Switch to real eSewa RC/production URL below.
//   Real RC URL  → 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
//   Real PROD URL→ 'https://epay.esewa.com.np/api/epay/main/v2/form'
define('ESEWA_URL', 'http://localhost:8080/E-commerce1/payment-demo/mock-esewa.php');
define('ESEWA_STATUS_URL', 'https://uat.esewa.com.np/api/epay/transaction/status');
define('KHALTI_PUBLIC_KEY', 'your-public-key');
define('KHALTI_SECRET_KEY', 'your-secret-key');

// CORS Settings
define('ALLOWED_ORIGINS', [
    'http://localhost:8080',
    'http://localhost:3000'
]);

// Rate Limiting
define('RATE_LIMIT_REQUESTS', 100); // requests per window
define('RATE_LIMIT_WINDOW', 60); // window in seconds

// Error Reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', dirname(__DIR__) . '/logs/error.log');
}

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
