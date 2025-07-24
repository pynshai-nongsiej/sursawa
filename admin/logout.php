<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Log the logout activity if user is logged in
if (isset($_SESSION['user_id'])) {
    try {
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, details, ip_address) VALUES (:user_id, 'logout', 'system', 'User logged out', :ip_address)");
        $stmt->execute([
            'user_id' => $_SESSION['user_id'],
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (PDOException $e) {
        // Just log the error, don't stop the logout process
        error_log("Error logging logout: " . $e->getMessage());
    }
}

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit;
?>
