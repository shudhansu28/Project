<?php
/**
 * JWT (JSON Web Token) Utility Class
 * For token generation and validation
 */

class JWT
{

    /**
     * Generate JWT token
     * @param array $payload
     * @return string
     */
    public static function encode($payload)
    {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        // Add expiry time
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac(
            'sha256',
            $headerEncoded . '.' . $payloadEncoded,
            JWT_SECRET,
            true
        );

        $signatureEncoded = self::base64UrlEncode($signature);

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
    }

    /**
     * Decode and validate JWT token
     * @param string $token
     * @return array|false
     */
    public static function decode($token)
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return false;
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        // Verify signature
        $signature = hash_hmac(
            'sha256',
            $headerEncoded . '.' . $payloadEncoded,
            JWT_SECRET,
            true
        );

        $signatureCheck = self::base64UrlEncode($signature);

        if ($signatureEncoded !== $signatureCheck) {
            return false;
        }

        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        // Check expiry
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }

        return $payload;
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data)
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Extract token from Authorization header
     * @return string|null
     */
    public static function getBearerToken()
    {
        $authHeader = null;

        // 1. Try getallheaders() with case-insensitive check
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $value;
                    break;
                }
            }
        }

        // 2. Try $_SERVER fallbacks (common in MAMP/Apache)
        if (!$authHeader) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        }

        if ($authHeader) {
            $matches = [];
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }
}
