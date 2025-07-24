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
    echo "Authentication required. Please log in.";
    exit;
}

echo "<h1>Fixing Subscriptions Table</h1>";

try {
    // Check if subscriptions table exists
    $hasSubscriptionsTable = false;
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
        $hasSubscriptionsTable = ($stmt->rowCount() > 0);
    } catch (PDOException $e) {
        echo "<p>Error checking for subscriptions table: " . $e->getMessage() . "</p>";
        $hasSubscriptionsTable = false;
    }
    
    // Create subscriptions table if it doesn't exist
    if (!$hasSubscriptionsTable) {
        echo "<p>Creating subscriptions table...</p>";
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
        echo "<p>Subscriptions table created successfully!</p>";
    } else {
        echo "<p>Subscriptions table already exists. Checking structure...</p>";
        
        // Check if all required columns exist
        $requiredColumns = [
            'id' => 'INT',
            'user_id' => 'INT',
            'subscription_type' => 'VARCHAR',
            'amount' => 'DECIMAL',
            'status' => 'ENUM',
            'created_at' => 'TIMESTAMP',
            'end_date' => 'TIMESTAMP'
        ];
        
        $columnsResult = $pdo->query("SHOW COLUMNS FROM subscriptions");
        $existingColumns = [];
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            $existingColumns[$column['Field']] = $column['Type'];
        }
        
        $missingColumns = array_diff_key($requiredColumns, $existingColumns);
        
        if (!empty($missingColumns)) {
            echo "<p>Adding missing columns to subscriptions table:</p>";
            foreach ($missingColumns as $column => $type) {
                echo "<p>Adding column: $column</p>";
                $nullability = ($column === 'end_date') ? 'NULL' : 'NOT NULL';
                $default = ($column === 'created_at') ? 'DEFAULT CURRENT_TIMESTAMP' : '';
                $pdo->exec("ALTER TABLE subscriptions ADD COLUMN $column $type $nullability $default");
            }
            echo "<p>All missing columns added successfully!</p>";
        } else {
            echo "<p>All required columns exist in the subscriptions table.</p>";
        }
    }
    
    // Check if subscription plans table exists
    $hasPlansTable = false;
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'subscription_plans'");
        $hasPlansTable = ($stmt->rowCount() > 0);
    } catch (PDOException $e) {
        echo "<p>Error checking for subscription_plans table: " . $e->getMessage() . "</p>";
        $hasPlansTable = false;
    }
    
    // Create subscription plans table if it doesn't exist
    if (!$hasPlansTable) {
        echo "<p>Creating subscription_plans table...</p>";
        $pdo->exec("CREATE TABLE subscription_plans (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(50) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            duration_days INT(11) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        )");
        
        // Insert default plans
        $stmt = $pdo->prepare("INSERT INTO subscription_plans (name, slug, description, price, duration_days) VALUES (?, ?, ?, ?, ?)");
        $defaultPlans = [
            ['Basic', 'basic', 'Access to premium lyrics and translations', 99, 30],
            ['Premium', 'premium', 'Full access to all premium features including artist chats', 199, 30],
            ['Annual Premium', 'annual-premium', 'Save with our annual plan', 1999, 365]
        ];
        
        foreach ($defaultPlans as $plan) {
            $stmt->execute($plan);
        }
        
        echo "<p>Subscription_plans table created and populated with default plans!</p>";
    } else {
        echo "<p>Subscription_plans table already exists.</p>";
    }
    
    echo "<p>All fixes completed successfully!</p>";
    echo "<p><a href='subscription_management.php'>Return to Subscription Management</a></p>";
    
} catch (PDOException $e) {
    echo "<p>Database error: " . $e->getMessage() . "</p>";
}
?>
