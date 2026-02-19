<?php
/**
 * Utility script to reset admin password
 * Use this if the default credentials documented in README do not work.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/User.php';

$userModel = new User();
$email = 'admin@ecommerce.com';
$newPassword = 'admin123';

header('Content-Type: text/plain');

try {
    $user = $userModel->findByEmail($email);
    if ($user) {
        if ($userModel->updatePassword($user['id'], $newPassword)) {
            echo "SUCCESS: Updated password for $email to '$newPassword'.\n";
            echo "Location: " . $email . "\n";
            echo "New Password: " . $newPassword . "\n\n";
            echo "IMPORTANT: Please delete this file (" . basename(__FILE__) . ") immediately for security reasons.";
        } else {
            echo "ERROR: Failed to update password.";
        }
    } else {
        echo "ERROR: Admin user not found with email $email.";
    }
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage();
}
