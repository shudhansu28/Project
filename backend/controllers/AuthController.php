<?php
/**
 * Authentication Controller
 * Handles user registration, login, password reset
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController
{

    private $userModel;
    private $validator;

    public function __construct()
    {
        $this->userModel = new User();
        $this->validator = new Validator();
    }

    /**
     * Register new user
     * POST /api/auth/register
     */
    public function register()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation rules
            $rules = [
                'name' => 'required|min:2|max:100',
                'email' => 'required|email',
                'password' => 'required|min:6',
                'password_confirmation' => 'required',
                'phone' => 'phone'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            // Check password confirmation
            if ($data['password'] !== $data['password_confirmation']) {
                Response::error('Password confirmation does not match', 422);
            }

            // Sanitize inputs
            $name = Validator::sanitizeString($data['name']);
            $email = Validator::sanitizeEmail($data['email']);
            $phone = isset($data['phone']) ? Validator::sanitizeString($data['phone']) : null;

            // Check if email already exists
            if ($this->userModel->findByEmail($email)) {
                Response::error('Email already registered', 422);
            }

            // Create user
            $userData = [
                'name' => $name,
                'email' => $email,
                'password' => $data['password'],
                'phone' => $phone,
                'role' => 'user'
            ];

            $userId = $this->userModel->create($userData);

            if ($userId) {
                // Get created user
                $user = $this->userModel->findById($userId);

                // Generate JWT token
                $token = JWT::encode([
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]);

                Response::success([
                    'user' => $user,
                    'token' => $token
                ], 'Registration successful', 201);
            } else {
                Response::serverError('Failed to create user');
            }
        } catch (Exception $e) {
            Response::serverError('Registration error: ' . $e->getMessage());
        }
    }

    /**
     * User login
     * POST /api/auth/login
     */
    public function login()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation
            $rules = [
                'email' => 'required|email',
                'password' => 'required'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            $email = Validator::sanitizeEmail($data['email']);
            $password = $data['password'];

            // Verify credentials
            $user = $this->userModel->verifyPassword($email, $password);

            if (!$user) {
                Response::error('Invalid email or password', 401);
            }

            if (!$user['is_active']) {
                Response::error('Account is inactive', 403);
            }

            // Generate JWT token
            $token = JWT::encode([
                'user_id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]);

            Response::success([
                'user' => $user,
                'token' => $token
            ], 'Login successful');
        } catch (Exception $e) {
            Response::serverError('Login error: ' . $e->getMessage());
        }
    }

    /**
     * Get current user profile
     * GET /api/auth/me
     */
    public function me()
    {
        try {
            $user = AuthMiddleware::authenticate();
            Response::success($user);
        } catch (Exception $e) {
            Response::serverError('Auth error: ' . $e->getMessage());
        }
    }

    /**
     * Update user profile
     * PUT /api/auth/profile
     */
    public function updateProfile()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation
            $rules = [
                'name' => 'min:2|max:100',
                'phone' => 'phone'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            $updateData = [];

            if (isset($data['name'])) {
                $updateData['name'] = Validator::sanitizeString($data['name']);
            }

            if (isset($data['phone'])) {
                $updateData['phone'] = Validator::sanitizeString($data['phone']);
            }

            if (empty($updateData)) {
                Response::error('No data to update', 400);
            }

            if ($this->userModel->update($user['id'], $updateData)) {
                $updatedUser = $this->userModel->findById($user['id']);
                Response::success($updatedUser, 'Profile updated successfully');
            } else {
                Response::serverError('Failed to update profile');
            }
        } catch (Exception $e) {
            Response::serverError('Update error: ' . $e->getMessage());
        }
    }

    /**
     * Change password
     * POST /api/auth/change-password
     */
    public function changePassword()
    {
        try {
            $user = AuthMiddleware::authenticate();
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation
            $rules = [
                'current_password' => 'required',
                'new_password' => 'required|min:6',
                'new_password_confirmation' => 'required'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            // Check password confirmation
            if ($data['new_password'] !== $data['new_password_confirmation']) {
                Response::error('Password confirmation does not match', 422);
            }

            // Verify current password
            $userWithPassword = $this->userModel->findByEmail($user['email']);
            if (!password_verify($data['current_password'], $userWithPassword['password'])) {
                Response::error('Current password is incorrect', 401);
            }

            // Update password
            if ($this->userModel->updatePassword($user['id'], $data['new_password'])) {
                Response::success(null, 'Password changed successfully');
            } else {
                Response::serverError('Failed to change password');
            }
        } catch (Exception $e) {
            Response::serverError('Change password error: ' . $e->getMessage());
        }
    }

    /**
     * Request password reset
     * POST /api/auth/forgot-password
     */
    public function forgotPassword()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation
            $rules = ['email' => 'required|email'];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            $email = Validator::sanitizeEmail($data['email']);

            // Generate reset token
            $token = $this->userModel->setResetToken($email);

            if ($token) {
                // In production, send email with reset link
                // For now, return token in response (REMOVE IN PRODUCTION!)
                $resetLink = APP_URL . "/reset-password?token=" . $token;

                Response::success([
                    'message' => 'Password reset link sent to email',
                    'reset_link' => $resetLink // REMOVE IN PRODUCTION
                ]);
            } else {
                // Don't reveal if email exists
                Response::success(['message' => 'If email exists, reset link will be sent']);
            }
        } catch (Exception $e) {
            Response::serverError('Forgot password error: ' . $e->getMessage());
        }
    }

    /**
     * Reset password with token
     * POST /api/auth/reset-password
     */
    public function resetPassword()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            // Validation
            $rules = [
                'token' => 'required',
                'password' => 'required|min:6',
                'password_confirmation' => 'required'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
            }

            // Check password confirmation
            if ($data['password'] !== $data['password_confirmation']) {
                Response::error('Password confirmation does not match', 422);
            }

            // Reset password
            if ($this->userModel->resetPassword($data['token'], $data['password'])) {
                Response::success(null, 'Password reset successful');
            } else {
                Response::error('Invalid or expired reset token', 400);
            }
        } catch (Exception $e) {
            Response::serverError('Reset password error: ' . $e->getMessage());
        }
    }

    /**
     * Verify email
     * GET /api/auth/verify-email?token=xxx
     */
    public function verifyEmail()
    {
        try {
            $token = $_GET['token'] ?? null;

            if (!$token) {
                Response::error('Verification token required', 400);
            }

            if ($this->userModel->verifyEmail($token)) {
                Response::success(null, 'Email verified successfully');
            } else {
                Response::error('Invalid or expired verification token', 400);
            }
        } catch (Exception $e) {
            Response::serverError('Email verification error: ' . $e->getMessage());
        }
    }

    /**
     * Logout (client-side token removal)
     * POST /api/auth/logout
     */
    public function logout()
    {
        // JWT is stateless, so logout is handled client-side
        // This endpoint can be used for logging or cleanup
        Response::success(null, 'Logged out successfully');
    }
}
