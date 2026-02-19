<?php
/**
 * Response Utility Class
 * Standardized JSON responses for API
 */

class Response
{

    /**
     * Send success response
     * @param mixed $data
     * @param string $message
     * @param int $statusCode
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200)
    {
        http_response_code($statusCode);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send error response
     * @param string $message
     * @param int $statusCode
     * @param array $errors
     */
    public static function error($message = 'Error occurred', $statusCode = 400, $errors = [])
    {
        http_response_code($statusCode);
        $response = [
            'success' => false,
            'message' => $message
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send validation error response
     * @param array $errors
     */
    public static function validationError($errors)
    {
        self::error('Validation failed', 422, $errors);
    }

    /**
     * Send unauthorized response
     * @param string $message
     */
    public static function unauthorized($message = 'Unauthorized access')
    {
        self::error($message, 401);
    }

    /**
     * Send forbidden response
     * @param string $message
     */
    public static function forbidden($message = 'Access forbidden')
    {
        self::error($message, 403);
    }

    /**
     * Send not found response
     * @param string $message
     */
    public static function notFound($message = 'Resource not found')
    {
        self::error($message, 404);
    }

    /**
     * Send server error response
     * @param string $message
     */
    public static function serverError($message = 'Internal server error')
    {
        self::error($message, 500);
    }
}
