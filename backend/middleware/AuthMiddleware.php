<?php
/**
 * Authentication Middleware
 * Validates JWT tokens and protects routes
 */

require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../models/User.php';

class AuthMiddleware
{

    /**
     * Verify JWT token and authenticate user
     * @return array User data
     */
    public static function authenticate()
    {
        $token = JWT::getBearerToken();

        if (!$token) {
            $msg = 'No token provided';
            if (APP_DEBUG) {
                // List some headers to see what's getting through
                $allHeaders = function_exists('getallheaders') ? getallheaders() : [];
                $headerKeys = implode(', ', array_keys($allHeaders));
                $msg .= ' (Headers received: ' . $headerKeys . ')';
            }
            Response::unauthorized($msg);
        }

        $payload = JWT::decode($token);

        if (!$payload) {
            Response::unauthorized('Invalid or expired token');
        }

        // Get user from database
        $userModel = new User();
        $user = $userModel->findById($payload['user_id']);

        if (!$user) {
            Response::unauthorized('User not found');
        }

        if (!$user['is_active']) {
            Response::forbidden('Account is inactive');
        }

        return $user;
    }

    /**
     * Require admin role
     * @return array User data
     */
    public static function requireAdmin()
    {
        $user = self::authenticate();

        if ($user['role'] !== 'admin') {
            Response::forbidden('Admin access required');
        }

        return $user;
    }

    /**
     * Require vendor or admin role
     * @return array User data
     */
    public static function requireVendor()
    {
        $user = self::authenticate();

        if (!in_array($user['role'], ['admin', 'vendor'])) {
            Response::forbidden('Vendor access required');
        }

        return $user;
    }

    /**
     * Optional authentication (doesn't fail if no token)
     * @return array|null User data or null
     */
    public static function optionalAuth()
    {
        $token = JWT::getBearerToken();

        if (!$token) {
            return null;
        }

        $payload = JWT::decode($token);

        if (!$payload) {
            return null;
        }

        $userModel = new User();
        $user = $userModel->findById($payload['user_id']);

        return $user && $user['is_active'] ? $user : null;
    }
}
