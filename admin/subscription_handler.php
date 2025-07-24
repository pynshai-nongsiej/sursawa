<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Debug: Check database connection
try {
    $pdo->query('SELECT 1');
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $subscriptionStatus = $_POST['subscription_status'] ?? 'none';
    $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 0;
    $durationUnit = $_POST['duration_unit'] ?? 'months';
    $notes = $_POST['notes'] ?? '';
    
    // Validate user ID
    if ($userId <= 0) {
        $_SESSION['error_message'] = 'Invalid user ID';
        header('Location: subscription_management.php');
        exit;
    }
    
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $_SESSION['error_message'] = 'User not found';
            header('Location: subscription_management.php');
            exit;
        }
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // Check if subscription_status column exists
        $columnExists = false;
        try {
            $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'subscription_status'");
            $columnExists = ($checkColumn->rowCount() > 0);
        } catch (PDOException $e) {
            // Column doesn't exist, we'll need to add it
            $columnExists = false;
        }
        
        // Add subscription_status column if it doesn't exist
        if (!$columnExists) {
            $pdo->exec("ALTER TABLE users ADD COLUMN subscription_status ENUM('none', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'none' AFTER is_premium");
        }
        
        // Update user's subscription status
        $stmt = $pdo->prepare("UPDATE users SET subscription_status = ? WHERE id = ?");
        $stmt->execute([$subscriptionStatus, $userId]);
        
        // If status is active, also update is_premium for backward compatibility
        $isPremium = ($subscriptionStatus === 'active') ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE users SET is_premium = ? WHERE id = ?");
        $stmt->execute([$isPremium, $userId]);
        
        // Add entry to transactions table for record keeping
        if ($action === 'add' || ($action === 'edit' && $subscriptionStatus === 'active')) {
            $amount = 999.00; // Default amount
            $description = "Premium subscription - ";
            
            switch ($durationUnit) {
                case 'days': 
                    $description .= "$duration days";
                    break;
                case 'years': 
                    $description .= "$duration years";
                    $amount = 999.00 * $duration;
                    break;
                default: // months
                    $description .= "$duration months";
                    $amount = ($duration >= 12) ? (999.00 * ($duration / 12)) : 99.00 * $duration;
            }
            
            // Check if transactions table exists
            $tableExists = false;
            try {
                $checkTable = $pdo->query("SHOW TABLES LIKE 'transactions'");
                $tableExists = ($checkTable->rowCount() > 0);
            } catch (PDOException $e) {
                // Table doesn't exist
                $tableExists = false;
            }
            
            // Create transactions table if it doesn't exist
            if (!$tableExists) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    user_id INT(11) NOT NULL,
                    amount DECIMAL(10,2) NOT NULL,
                    description TEXT,
                    payment_method VARCHAR(50) DEFAULT 'admin',
                    status ENUM('pending', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'completed',
                    transaction_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY user_id (user_id),
                    CONSTRAINT transactions_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
            
            // Add transaction record
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description, payment_method, status) 
                                  VALUES (?, ?, ?, 'admin', 'completed')");
            $stmt->execute([$userId, $amount, $description]);
        }
        
        // Log the action
        $actionType = ($action === 'add') ? 'added' : 'updated';
        
        // Check if activity_log table exists
        $logTableExists = false;
        try {
            $checkTable = $pdo->query("SHOW TABLES LIKE 'activity_log'");
            $logTableExists = ($checkTable->rowCount() > 0);
        } catch (PDOException $e) {
            // Table doesn't exist
            $logTableExists = false;
        }
        
        // Create activity_log table if it doesn't exist
        if (!$logTableExists) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
                id INT(11) NOT NULL AUTO_INCREMENT,
                user_id INT(11) NOT NULL,
                action VARCHAR(50) NOT NULL,
                entity_type VARCHAR(50) NOT NULL,
                entity_id INT(11),
                details TEXT,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY user_id (user_id),
                CONSTRAINT activity_log_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        
        // Add log entry
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $actionType,
            'subscription',
            $userId,
            "$actionType subscription for user {$user['username']} to status: $subscriptionStatus"
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success_message'] = "Successfully $actionType subscription for user {$user['username']}";
    } catch (PDOException $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    }
    
    // Redirect back to billing page
    header('Location: subscription_management.php');
    exit;
} else {
    // Invalid request method
    header('Location: subscription_management.php');
    exit;
}
