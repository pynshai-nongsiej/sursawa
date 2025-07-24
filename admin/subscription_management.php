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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Handle different actions
        switch ($_POST['action']) {
            case 'delete_subscription':
                try {
                    $userId = (int)$_POST['user_id'];
                    
                    // Get subscription details before deleting for logging
                    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active'");
                    $stmt->execute([$userId]);
                    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$subscription) {
                        // Also check user_subscriptions table if it exists
                        try {
                            $stmt = $pdo->query("SHOW TABLES LIKE 'user_subscriptions'");
                            if ($stmt->rowCount() > 0) {
                                $stmt = $pdo->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? AND status = 'active'");
                                $stmt->execute([$userId]);
                                $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
                            }
                        } catch (PDOException $e) {
                            // Ignore if table doesn't exist
                        }
                    }
                    
                    // Update user status in users table - ensure we're setting subscription_status to 'cancelled' and is_premium to 0
                    $stmt = $pdo->prepare("UPDATE users SET subscription_status = 'cancelled', is_premium = 0, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$userId]);
                    
                    // Also update any related session variables if this user is currently logged in
                    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $userId) {
                        $_SESSION['user_premium'] = false;
                    }
                    
                    // Add a cancellation transaction record
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
                        if ($stmt->rowCount() > 0) {
                            // First check which date column exists in the transactions table
                            $dateColumn = 'created_at';
                            $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
                            while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
                                if ($column['Field'] === 'transaction_date') {
                                    $dateColumn = 'transaction_date';
                                    break;
                                }
                            }
                            
                            $planName = isset($subscription['subscription_type']) ? 
                                       $subscription['subscription_type'] : 
                                       (isset($subscription['plan_name']) ? $subscription['plan_name'] : 'Premium');
                            $description = "Admin cancelled $planName Plan Subscription";
                            
                            $stmt = $pdo->prepare("INSERT INTO transactions 
                                                  (user_id, amount, description, payment_method, status, $dateColumn) 
                                                  VALUES (?, 0, ?, 'admin', 'completed', NOW())");
                            $stmt->execute([$userId, $description]);
                        }
                    } catch (PDOException $e) {
                        // Log error but don't fail the operation
                        error_log("Error creating cancellation transaction: " . $e->getMessage());
                    }
                    
                    // Mark all subscriptions as cancelled in subscriptions table if it exists
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
                        if ($stmt->rowCount() > 0) {
                            $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', end_date = NOW() WHERE user_id = ? AND status = 'active'");
                            $stmt->execute([$userId]);
                        }
                    } catch (PDOException $e) {
                        // Ignore if table doesn't exist
                    }
                    
                    // Mark all subscriptions as cancelled in user_subscriptions table if it exists
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'user_subscriptions'");
                        if ($stmt->rowCount() > 0) {
                            $stmt = $pdo->prepare("UPDATE user_subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
                            $stmt->execute([$userId]);
                        }
                    } catch (PDOException $e) {
                        // Ignore if table doesn't exist
                    }
                    
                    // IMPORTANT: Check if there are any pending transactions for this user and cancel them
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
                        if ($stmt->rowCount() > 0) {
                            // Update any pending transactions to cancelled
                            $stmt = $pdo->prepare("UPDATE transactions SET status = 'cancelled' 
                                                   WHERE user_id = ? AND status = 'pending' AND 
                                                   (description LIKE '%subscription%' OR description LIKE '%plan%')");
                            $stmt->execute([$userId]);
                        }
                    } catch (PDOException $e) {
                        // Ignore if table doesn't exist
                    }
                    
                    // Log activity
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'activity_log'");
                        if ($stmt->rowCount() > 0) {
                            $details = "Cancelled subscription";
                            if ($subscription) {
                                $plan = isset($subscription['subscription_type']) ? $subscription['subscription_type'] : 
                                       (isset($subscription['plan_name']) ? $subscription['plan_name'] : 'Premium');
                                $amount = isset($subscription['amount']) ? $subscription['amount'] : 
                                         (isset($subscription['price']) ? $subscription['price'] : '0.00');
                                $details = "Cancelled subscription plan: {$plan} (₹{$amount})";
                            }
                            
                            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                                VALUES (?, ?, ?, ?, ?, NOW())");
                            $stmt->execute([$_SESSION['user_id'], 'delete', 'subscription', $userId, $details]);
                        }
                    } catch (PDOException $e) {
                        // Ignore activity log errors
                    }
                    
                    $successMessage = "Subscription plan cancelled successfully! User is no longer a premium member.";
                } catch (Exception $e) {
                    $errorMessage = "Error cancelling subscription: " . $e->getMessage();
                }
                break;
            case 'update_status':
                try {
                    $userId = (int)$_POST['user_id'];
                    $status = $_POST['subscription_status'];
                    
                    // Update subscription status
                    $stmt = $pdo->prepare("UPDATE users SET subscription_status = ? WHERE id = ?");
                    $stmt->execute([$status, $userId]);
                    
                    // Update is_premium for backward compatibility
                    $isPremium = ($status === 'active') ? 1 : 0;
                    $stmt = $pdo->prepare("UPDATE users SET is_premium = ? WHERE id = ?");
                    $stmt->execute([$isPremium, $userId]);
                    
                    // If status is active and plan is selected, update or insert subscription record
                    if ($status === 'active' && isset($_POST['subscription_plan']) && !empty($_POST['subscription_plan'])) {
                        $plan = $_POST['subscription_plan'];
                        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
                        
                        // Check if subscriptions table exists
                        $hasSubscriptionsTable = false;
                        try {
                            $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
                            $hasSubscriptionsTable = ($stmt->rowCount() > 0);
                        } catch (PDOException $e) {
                            // Table doesn't exist
                            $hasSubscriptionsTable = false;
                        }
                        
                        // Create subscriptions table if it doesn't exist
                        if (!$hasSubscriptionsTable) {
                            $pdo->exec("CREATE TABLE subscriptions (
                                id INT(11) NOT NULL AUTO_INCREMENT,
                                user_id INT(11) NOT NULL,
                                subscription_type VARCHAR(50) NOT NULL,
                                amount DECIMAL(10,2) NOT NULL,
                                status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
                                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                end_date TIMESTAMP NULL,
                                PRIMARY KEY (id)
                            )");
                        }
                        
                        // Check if transactions table exists
                        $hasTransactionsTable = false;
                        try {
                            $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
                            $hasTransactionsTable = ($stmt->rowCount() > 0);
                        } catch (PDOException $e) {
                            // Table doesn't exist
                            $hasTransactionsTable = false;
                        }
                        
                        // Calculate end date based on subscription plan
                        $endDate = new DateTime();
                        switch ($plan) {
                            case 'basic':
                                $endDate->add(new DateInterval('P1M')); // 1 month
                                break;
                            case 'premium':
                                $endDate->add(new DateInterval('P1M')); // 1 month
                                break;
                            case 'annual-premium':
                                $endDate->add(new DateInterval('P1Y')); // 1 year
                                break;
                            default:
                                $endDate->add(new DateInterval('P1M')); // Default to 1 month
                                break;
                        }
                        
                        // Check for existing active subscription for this user
                        $existingSubscription = false;
                        try {
                            $checkStmt = $pdo->prepare("SELECT id FROM subscriptions WHERE user_id = ? AND status = 'active'");
                            $checkStmt->execute([$userId]);
                            $existingSubscription = $checkStmt->fetch(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                            // Ignore errors, assume no existing subscription
                        }
                        
                        if ($existingSubscription) {
                            // Update existing subscription
                            $stmt = $pdo->prepare("UPDATE subscriptions 
                                SET subscription_type = ?, amount = ?, end_date = ?, status = 'active' 
                                WHERE user_id = ? AND status = 'active'");
                            $stmt->execute([$plan, $amount, $endDate->format('Y-m-d H:i:s'), $userId]);
                        } else {
                            // Insert new subscription record
                            $stmt = $pdo->prepare("INSERT INTO subscriptions 
                                (user_id, subscription_type, amount, status, end_date) 
                                VALUES (?, ?, ?, 'active', ?)");
                            $stmt->execute([$userId, $plan, $amount, $endDate->format('Y-m-d H:i:s')]);
                        }
                        
                        // IMPORTANT: Also update or insert into user_subscriptions table if it exists
                        // This ensures changes are reflected on the user-facing pages
                        try {
                            $stmt = $pdo->query("SHOW TABLES LIKE 'user_subscriptions'");
                            if ($stmt->rowCount() > 0) {
                                // First check if there's an existing record
                                $checkStmt = $pdo->prepare("SELECT id FROM user_subscriptions WHERE user_id = ? AND status = 'active'");
                                $checkStmt->execute([$userId]);
                                $existingUserSub = $checkStmt->fetch(PDO::FETCH_ASSOC);
                                
                                // Also check if there's a subscription_plans table to get the plan_id
                                $planId = null;
                                try {
                                    $planStmt = $pdo->query("SHOW TABLES LIKE 'subscription_plans'");
                                    if ($planStmt->rowCount() > 0) {
                                        // Try to find the plan by name
                                        $planStmt = $pdo->prepare("SELECT id FROM subscription_plans WHERE name LIKE ? OR name LIKE ? LIMIT 1");
                                        $planStmt->execute(['%' . $plan . '%', '%' . ucfirst($plan) . '%']);
                                        $planResult = $planStmt->fetch(PDO::FETCH_ASSOC);
                                        if ($planResult) {
                                            $planId = $planResult['id'];
                                        }
                                    }
                                } catch (PDOException $e) {
                                    // Ignore errors
                                }
                                
                                if ($existingUserSub) {
                                    // Update existing user subscription
                                    if ($planId) {
                                        $stmt = $pdo->prepare("UPDATE user_subscriptions 
                                            SET plan_id = ?, end_date = ?, status = 'active' 
                                            WHERE id = ?");
                                        $stmt->execute([$planId, $endDate->format('Y-m-d H:i:s'), $existingUserSub['id']]);
                                    } else {
                                        $stmt = $pdo->prepare("UPDATE user_subscriptions 
                                            SET end_date = ?, status = 'active' 
                                            WHERE id = ?");
                                        $stmt->execute([$endDate->format('Y-m-d H:i:s'), $existingUserSub['id']]);
                                    }
                                } else {
                                    // Insert new user subscription record
                                    if ($planId) {
                                        $stmt = $pdo->prepare("INSERT INTO user_subscriptions 
                                            (user_id, plan_id, status, end_date) 
                                            VALUES (?, ?, 'active', ?)");
                                        $stmt->execute([$userId, $planId, $endDate->format('Y-m-d H:i:s')]);
                                    }
                                }
                            }
                        } catch (PDOException $e) {
                            // Log error but continue
                            error_log('Error updating user_subscriptions: ' . $e->getMessage());
                        }
                        
                        // Add transaction record if transactions table exists and only if this is a new transaction
                        if ($hasTransactionsTable) {
                            // First check which date column exists in the transactions table
                            $dateColumn = 'transaction_date'; // Default column name
                            try {
                                $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
                                $hasTransactionDate = false;
                                $hasCreatedAt = false;
                                
                                while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
                                    if ($column['Field'] === 'transaction_date') {
                                        $dateColumn = 'transaction_date';
                                        $hasTransactionDate = true;
                                        break;
                                    } else if ($column['Field'] === 'created_at') {
                                        $dateColumn = 'created_at';
                                        $hasCreatedAt = true;
                                        break;
                                    }
                                }
                                
                                // If neither column exists, add transaction_date column
                                if (!$hasTransactionDate && !$hasCreatedAt) {
                                    $pdo->exec("ALTER TABLE transactions ADD COLUMN transaction_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
                                }
                            } catch (PDOException $e) {
                                // Ignore errors, use default column name
                            }
                            
                            // Check if a transaction for this plan already exists (to prevent duplicates)
                            $description = ucfirst($plan) . ' Plan Subscription';
                            
                            // First check if user already has any ACTIVE subscription transactions for THIS PLAN
                            // Only look for transactions that match the current plan and are recent (last 30 days)
                            $checkStmt = $pdo->prepare("SELECT id FROM transactions 
                                WHERE user_id = ? AND description = ? AND status = 'completed' 
                                AND $dateColumn > DATE_SUB(NOW(), INTERVAL 30 DAY)");
                            $checkStmt->execute([$userId, $description]);
                            
                            if ($checkStmt->rowCount() > 0) {
                                // User already has a subscription transaction - do NOT create a new one
                                // This prevents duplicate transactions when updating subscriptions
                                // Instead, update the existing transaction with all relevant fields
                                $existingTransId = $checkStmt->fetchColumn();
                                $stmt = $pdo->prepare("UPDATE transactions 
                                    SET description = ?, amount = ?, status = 'completed', 
                                        payment_method = 'admin', $dateColumn = NOW() 
                                    WHERE id = ?");
                                $stmt->execute([$description, $amount, $existingTransId]);
                            } else {
                                // No existing transaction found, create a new one only for new subscriptions
                                $stmt = $pdo->prepare("INSERT INTO transactions 
                                    (user_id, amount, description, payment_method, status) 
                                    VALUES (?, ?, ?, 'admin', 'completed')");
                                $stmt->execute([$userId, $amount, $description]);
                            }
                        }
                    }
                    
                    // Log activity if the table exists
                    try {
                        $stmt = $pdo->query("SHOW TABLES LIKE 'activity_log'");
                        if ($stmt->rowCount() > 0) {
                            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                                VALUES (?, ?, ?, ?, ?, NOW())");
                            $stmt->execute([$_SESSION['user_id'], 'update', 'subscription', $userId, "Updated subscription status to: $status"]);
                        }
                    } catch (PDOException $e) {
                        // Ignore activity log errors
                    }
                    
                    $successMessage = "Subscription updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating subscription: " . $e->getMessage();
                }
                break;
                
            case 'add_transaction':
                try {
                    $userId = (int)$_POST['user_id'];
                    $amount = (float)$_POST['amount'];
                    $description = $_POST['description'];
                    $paymentMethod = $_POST['payment_method'];
                    $status = $_POST['status'];
                    
                    // Add transaction
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description, payment_method, status) 
                                          VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$userId, $amount, $description, $paymentMethod, $status]);
                    
                    // If transaction is completed and for a subscription, update user's subscription status
                    if ($status === 'completed' && strpos(strtolower($description), 'subscription') !== false) {
                        $stmt = $pdo->prepare("UPDATE users SET subscription_status = 'active', is_premium = 1 WHERE id = ?");
                        $stmt->execute([$userId]);
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'create', 'transaction', $pdo->lastInsertId(), "Added transaction: $description"]);
                    
                    $successMessage = "Transaction added successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error adding transaction: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get subscription statistics
try {
    // Check if subscription_status column exists
    $hasSubscriptionStatus = false;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'subscription_status'");
        $hasSubscriptionStatus = ($stmt->rowCount() > 0);
    } catch (PDOException $e) {
        // Column doesn't exist
        $hasSubscriptionStatus = false;
    }
    
    // Add subscription_status column if it doesn't exist
    if (!$hasSubscriptionStatus) {
        $pdo->exec("ALTER TABLE users ADD COLUMN subscription_status ENUM('none', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'none' AFTER is_premium");
    }
    
    // Get subscription statistics
    $subscriptionStats = [
        'total_users' => 0,
        'active_subscriptions' => 0,
        'expired_subscriptions' => 0,
        'cancelled_subscriptions' => 0,
        'none_subscriptions' => 0
    ];
    
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN subscription_status = 'active' THEN 1 ELSE 0 END) as active_subscriptions,
        SUM(CASE WHEN subscription_status = 'expired' THEN 1 ELSE 0 END) as expired_subscriptions,
        SUM(CASE WHEN subscription_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_subscriptions,
        SUM(CASE WHEN subscription_status = 'none' OR subscription_status IS NULL THEN 1 ELSE 0 END) as none_subscriptions
    FROM users");
    $subscriptionStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get revenue statistics
    $revenueStats = [
        'total_revenue' => 0,
        'current_month_revenue' => 0,
        'pending_revenue' => 0
    ];
    
    // Check if transactions table exists
    $hasTransactionsTable = false;
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
        $hasTransactionsTable = ($stmt->rowCount() > 0);
    } catch (PDOException $e) {
        // Table doesn't exist
        $hasTransactionsTable = false;
    }
    
    // Create transactions table if it doesn't exist
    if (!$hasTransactionsTable) {
        // Check if the transactions table already exists and get its structure
        $tableExists = false;
        $columns = [];
        
        try {
            $tableExists = $pdo->query("SHOW TABLES LIKE 'transactions'")->rowCount() > 0;
            
            if ($tableExists) {
                // Get existing columns
                $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
                while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
                    $columns[] = $column['Field'];
                }
            }
        } catch (PDOException $e) {
            // Table doesn't exist or can't be accessed
            $tableExists = false;
        }
        
        if (!$tableExists) {
            // Create the transactions table if it doesn't exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
                id INT(11) NOT NULL AUTO_INCREMENT,
                user_id INT(11) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                description TEXT,
                payment_method VARCHAR(50) DEFAULT 'admin',
                status ENUM('pending', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'completed',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY user_id (user_id),
                CONSTRAINT transactions_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } else {
            // Add any missing columns that we need
            if (!in_array('created_at', $columns) && !in_array('transaction_date', $columns)) {
                $pdo->exec("ALTER TABLE transactions ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
            }
            
            if (!in_array('payment_method', $columns)) {
                $pdo->exec("ALTER TABLE transactions ADD COLUMN payment_method VARCHAR(50) DEFAULT 'admin'");
            }
            
            if (!in_array('description', $columns)) {
                $pdo->exec("ALTER TABLE transactions ADD COLUMN description TEXT");
            }
        }
    }
    
    if ($hasTransactionsTable) {
        // Check if transactions table has transaction_date or created_at column
        $dateColumn = 'created_at';
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            if ($column['Field'] === 'transaction_date') {
                $dateColumn = 'transaction_date';
                break;
            }
        }
        
        // Get revenue statistics using the appropriate date column
        $stmt = $pdo->query("SELECT 
            SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN status = 'completed' AND MONTH($dateColumn) = MONTH(CURRENT_DATE()) AND YEAR($dateColumn) = YEAR(CURRENT_DATE()) THEN amount ELSE 0 END) as current_month_revenue,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_revenue
        FROM transactions");
        $revenueStats = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get recent transactions
    $recentTransactions = [];
    if ($hasTransactionsTable) {
        // Use the appropriate date column for ordering
        $stmt = $pdo->query("SELECT t.*, u.username 
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            ORDER BY t.$dateColumn DESC
            LIMIT 10");
        $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get all users with subscription info
    // Check if subscriptions table exists
    $hasSubscriptionsTable = false;
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
        $hasSubscriptionsTable = ($stmt->rowCount() > 0);
    } catch (PDOException $e) {
        // Table doesn't exist
        $hasSubscriptionsTable = false;
    }
    
    if ($hasSubscriptionsTable) {
        // Use a simpler query that works with all MySQL versions
        // First get all users
        $stmt = $pdo->query("SELECT id, username, email, subscription_status, is_premium, created_at FROM users ORDER BY username ASC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Then get the most recent subscription for each user
        foreach ($users as $key => $user) {
            $subStmt = $pdo->prepare("SELECT subscription_type, amount, end_date, status 
                                    FROM subscriptions 
                                    WHERE user_id = ? 
                                    ORDER BY created_at DESC LIMIT 1");
            $subStmt->execute([$user['id']]);
            $subscription = $subStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($subscription) {
                $users[$key]['subscription_type'] = $subscription['subscription_type'];
                $users[$key]['amount'] = $subscription['amount'];
                $users[$key]['end_date'] = $subscription['end_date'];
                $users[$key]['sub_status'] = $subscription['status'];
            } else {
                $users[$key]['subscription_type'] = null;
                $users[$key]['amount'] = null;
                $users[$key]['end_date'] = null;
                $users[$key]['sub_status'] = null;
            }
        }
            
        // Update any users whose subscription is cancelled but status doesn't reflect it
        // Using a safer approach with a separate query
        try {
            // First get users with cancelled subscriptions
            $stmt = $pdo->query("SELECT DISTINCT user_id FROM subscriptions WHERE status = 'cancelled'");
            $cancelledUserIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Then update those users if their status is still active
            if (!empty($cancelledUserIds)) {
                $placeholders = implode(',', array_fill(0, count($cancelledUserIds), '?'));
                $updateStmt = $pdo->prepare("UPDATE users SET subscription_status = 'cancelled', is_premium = 0 
                                           WHERE id IN ($placeholders) AND subscription_status = 'active'");
                $updateStmt->execute($cancelledUserIds);
            }
        } catch (PDOException $e) {
            // Log error but continue
            error_log('Error updating cancelled users: ' . $e->getMessage());
        }
    } else {
        // Just get user info without subscription details
        $stmt = $pdo->query("SELECT id, username, email, subscription_status, is_premium, created_at FROM users ORDER BY username ASC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add null values for subscription fields
        foreach ($users as $key => $user) {
            $users[$key]['subscription_type'] = null;
            $users[$key]['amount'] = null;
            $users[$key]['end_date'] = null;
            $users[$key]['sub_status'] = null;
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = "Database error: " . $e->getMessage();
    $subscriptionStats = ['total_users' => 0, 'active_subscriptions' => 0, 'expired_subscriptions' => 0, 'cancelled_subscriptions' => 0, 'none_subscriptions' => 0];
    $revenueStats = ['total_revenue' => 0, 'current_month_revenue' => 0, 'pending_revenue' => 0];
    $recentTransactions = [];
    $users = [];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Subscription Management</h1>
        <div>
            <a href="subscription_analytics.php" class="btn btn-info me-2">
                <i class="fas fa-chart-pie me-2"></i> Subscription Analytics
            </a>
            <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                <i class="fas fa-plus me-2"></i> Add Transaction
            </button>
            <a href="reports.php?type=subscriptions" class="btn btn-outline-primary">
                <i class="fas fa-file-export me-2"></i> Generate Report
            </a>
        </div>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $successMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Subscription Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $subscriptionStats['total_users']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Subscriptions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $subscriptionStats['active_subscriptions']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($revenueStats['total_revenue'] ?? 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Current Month Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($revenueStats['current_month_revenue'] ?? 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- User Subscription Management -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">User Subscription Management</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="subscriptionsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Subscription Status</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Expiry Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): 
                            $status_class = '';
                            switch ($user['subscription_status'] ?? 'none') {
                                case 'active': $status_class = 'bg-success'; break;
                                case 'expired': $status_class = 'bg-warning'; break;
                                case 'cancelled': $status_class = 'bg-danger'; break;
                                default: $status_class = 'bg-secondary'; break;
                            }
                        ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo ucfirst($user['subscription_status'] ?? 'none'); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['subscription_type']): ?>
                                    <span class="badge bg-info">
                                        <?php echo ucfirst($user['subscription_type']); ?>
                                    </span>
                                    <?php if (isset($user['sub_status']) && $user['sub_status'] === 'cancelled'): ?>
                                        <small class="text-danger d-block font-weight-bold">
                                            (Cancelled)
                                        </small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['amount']): ?>
                                    ₹<?php echo number_format($user['amount'], 2); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['end_date']): ?>
                                    <?php echo date('M d, Y', strtotime($user['end_date'])); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary edit-subscription" 
                                        data-id="<?php echo $user['id']; ?>"
                                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                        data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                        data-status="<?php echo $user['subscription_status'] ?? 'none'; ?>"
                                        data-plan="<?php echo $user['subscription_type'] ?? ''; ?>"
                                        data-amount="<?php echo $user['amount'] ?? ''; ?>"
                                        data-bs-toggle="modal" data-bs-target="#editSubscriptionModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="user_transactions.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-history"></i>
                                </a>
                                <?php if ($user['subscription_status'] == 'active'): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this subscription? This will cancel the user\'s subscription plan.')">
                                    <input type="hidden" name="action" value="delete_subscription">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No users found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Recent Transactions</h6>
            <a href="transactions.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="transactionsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransactions as $transaction): 
                            $status_class = '';
                            switch ($transaction['status']) {
                                case 'completed': $status_class = 'bg-success'; break;
                                case 'pending': $status_class = 'bg-warning'; break;
                                case 'failed': $status_class = 'bg-danger'; break;
                                case 'cancelled': $status_class = 'bg-secondary'; break;
                            }
                        ?>
                        <tr>
                            <td><?php echo $transaction['id']; ?></td>
                            <td><?php echo htmlspecialchars($transaction['username']); ?></td>
                            <td>₹<?php echo number_format($transaction['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                            <td><?php echo ucfirst($transaction['payment_method']); ?></td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                            <td><?php 
                                // Use either transaction_date or created_at, whichever exists
                                $dateField = isset($transaction['transaction_date']) ? 'transaction_date' : 'created_at';
                                echo date('M d, Y H:i', strtotime($transaction[$dateField])); 
                            ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentTransactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No transactions found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subscription Modal -->
<div class="modal fade" id="editSubscriptionModal" tabindex="-1" aria-labelledby="editSubscriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubscriptionModalLabel">Edit User Subscription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" id="edit_user_id" name="user_id" value="">
                    
                    <div class="mb-3">
                        <p><strong>User:</strong> <span id="edit_user_info"></span></p>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_subscription_status" class="form-label">Subscription Status</label>
                        <select class="form-select" id="edit_subscription_status" name="subscription_status" required>
                            <option value="none">None</option>
                            <option value="active">Active</option>
                            <option value="expired">Expired</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div id="plan_details" style="display: none;">
                        <div class="mb-3">
                            <label for="edit_subscription_plan" class="form-label">Subscription Plan</label>
                            <select class="form-select" id="edit_subscription_plan" name="subscription_plan">
                                <option value="">Select a plan</option>
                                <option value="basic">Basic (₹99)</option>
                                <option value="premium">Premium (₹199)</option>
                                <option value="annual-premium">Annual Premium (₹1,999)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_amount" class="form-label">Amount (₹)</label>
                            <input type="number" step="0.01" class="form-control" id="edit_amount" name="amount" placeholder="Enter amount">
                            <small class="form-text text-muted">Amount will be auto-filled based on plan selection</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Subscription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Transaction Modal -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-labelledby="addTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTransactionModalLabel">Add Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_transaction">
                    
                    <div class="mb-3">
                        <label for="user_id" class="form-label">Select User</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">Select a user...</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount (₹)</label>
                        <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <option value="admin">Admin (Manual)</option>
                            <option value="paytm">Paytm</option>
                            <option value="upi">UPI</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Failed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript for handling modals -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables if available
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#subscriptionsTable').DataTable();
        $('#transactionsTable').DataTable();
    }
    
    // Handle edit subscription modal
    document.querySelectorAll('.edit-subscription').forEach(function(button) {
        button.addEventListener('click', function() {
            var userId = this.getAttribute('data-id');
            var username = this.getAttribute('data-username');
            var email = this.getAttribute('data-email');
            var status = this.getAttribute('data-status');
            var plan = this.getAttribute('data-plan');
            var amount = this.getAttribute('data-amount');
            
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_user_info').textContent = username + ' (' + email + ')';
            document.getElementById('edit_subscription_status').value = status;
            
            // Show/hide plan details based on subscription status
            togglePlanDetails(status);
            
            // Set plan and amount if available
            if (plan) {
                document.getElementById('edit_subscription_plan').value = plan;
            }
            if (amount) {
                document.getElementById('edit_amount').value = amount;
            }
        });
    });
    
    // Toggle plan details visibility based on subscription status
    document.getElementById('edit_subscription_status').addEventListener('change', function() {
        togglePlanDetails(this.value);
    });
    
    // Auto-fill amount based on plan selection
    document.getElementById('edit_subscription_plan').addEventListener('change', function() {
        var plan = this.value;
        var amount = 0;
        
        switch(plan) {
            case 'basic':
                amount = 99;
                break;
            case 'premium':
                amount = 199;
                break;
            case 'annual-premium':
                amount = 1999;
                break;
        }
        
        document.getElementById('edit_amount').value = amount;
    });
});

// Function to toggle plan details visibility
function togglePlanDetails(status) {
    var planDetails = document.getElementById('plan_details');
    if (status === 'active') {
        planDetails.style.display = 'block';
    } else {
        planDetails.style.display = 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
