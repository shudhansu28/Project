<?php
/**
 * User Model
 * Handles user-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class User
{

    private $conn;
    private $table = 'users';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Create new user
     * @param array $data
     * @return int|false User ID or false
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (name, email, password, phone, role, verification_token) 
                  VALUES (:name, :email, :password, :phone, :role, :verification_token)";

        $stmt = $this->conn->prepare($query);

        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        $verificationToken = bin2hex(random_bytes(32));

        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':role', $data['role']);
        $stmt->bindParam(':verification_token', $verificationToken);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Find user by email
     * @param string $email
     * @return array|false
     */
    public function findByEmail($email)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Find user by ID
     * @param int $id
     * @return array|false
     */
    public function findById($id)
    {
        $query = "SELECT id, name, email, phone, role, email_verified_at, is_active, created_at 
                  FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Verify user password
     * @param string $email
     * @param string $password
     * @return array|false User data or false
     */
    public function verifyPassword($email, $password)
    {
        $user = $this->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            // Remove password from returned data
            unset($user['password']);
            return $user;
        }

        return false;
    }

    /**
     * Update user
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        $allowedFields = ['name', 'phone', 'is_active', 'role'];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($fields)) {
            return false;
        }

        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($params);
    }

    /**
     * Update password
     * @param int $id
     * @param string $newPassword
     * @return bool
     */
    public function updatePassword($id, $newPassword)
    {
        $query = "UPDATE " . $this->table . " SET password = :password WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Verify email
     * @param string $token
     * @return bool
     */
    public function verifyEmail($token)
    {
        $query = "UPDATE " . $this->table . " 
                  SET email_verified_at = NOW(), verification_token = NULL 
                  WHERE verification_token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    /**
     * Set password reset token
     * @param string $email
     * @return string|false Token or false
     */
    public function setResetToken($email)
    {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + PASSWORD_RESET_EXPIRY);

        $query = "UPDATE " . $this->table . " 
                  SET reset_token = :token, reset_token_expires = :expires 
                  WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':expires', $expires);
        $stmt->bindParam(':email', $email);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            return $token;
        }

        return false;
    }

    /**
     * Reset password with token
     * @param string $token
     * @param string $newPassword
     * @return bool
     */
    public function resetPassword($token, $newPassword)
    {
        $query = "UPDATE " . $this->table . " 
                  SET password = :password, reset_token = NULL, reset_token_expires = NULL 
                  WHERE reset_token = :token AND reset_token_expires > NOW()";
        $stmt = $this->conn->prepare($query);

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':token', $token);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    /**
     * Get all users (admin only)
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function getAll($page = 1, $limit = 20)
    {
        $offset = ($page - 1) * $limit;

        $query = "SELECT id, name, email, phone, role, email_verified_at, is_active, created_at 
                  FROM " . $this->table . " 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get total user count
     * @return int
     */
    public function getTotalCount()
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        $stmt = $this->conn->query($query);
        $result = $stmt->fetch();
        return $result['total'];
    }

    /**
     * Toggle user active status
     * @param int $id
     * @return bool
     */
    public function toggleActive($id)
    {
        $query = "UPDATE " . $this->table . " SET is_active = NOT is_active WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }
}
