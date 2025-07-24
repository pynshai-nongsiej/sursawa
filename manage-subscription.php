<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// If not logged in, redirect to login page
if (!$is_logged_in) {
    header('Location: login.php?redirect=manage-subscription');
    exit;
}

// Initialize variables
$subscription_details = null;
$subscription_end_date = null;
$has_active_subscription = false;
$message = '';
$error = '';

// Process subscription cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_subscription') {
    try {
        // Get subscription details before cancellation for logging
        $subscription_info = null;
        
        // Check user_subscriptions table first
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'user_subscriptions'");
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$_SESSION['user_id']]);
                $subscription_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($subscription_info) {
                    // Mark subscription as cancelled in user_subscriptions table and set end date to now
                    $stmt = $pdo->prepare("UPDATE user_subscriptions SET status = 'cancelled', end_date = NOW() WHERE id = ?");
                    $stmt->execute([$subscription_info['id']]);
                }
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist
        }
        
        // Also check subscriptions table if it exists
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$_SESSION['user_id']]);
                $sub = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($sub) {
                    // Mark subscription as cancelled in subscriptions table and set end date to now
                    $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', end_date = NOW() WHERE id = ?");
                    $stmt->execute([$sub['id']]);
                    
                    if (!$subscription_info) {
                        $subscription_info = $sub;
                    }
                }
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist
        }
        
        // Update user status in users table - ensure we're setting subscription_status to 'cancelled' and is_premium to 0
        $stmt = $pdo->prepare("UPDATE users SET subscription_status = 'cancelled', is_premium = 0, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        // Also update the session variable if it exists
        if (isset($_SESSION['user_premium'])) {
            $_SESSION['user_premium'] = false;
        }
        
        // IMPORTANT: Handle transactions properly when cancelling subscription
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
                
                // 1. Cancel any pending transactions related to subscriptions
                $stmt = $pdo->prepare("UPDATE transactions SET status = 'cancelled' 
                                       WHERE user_id = ? AND status = 'pending' AND 
                                       (description LIKE '%subscription%' OR description LIKE '%plan%')");
                $stmt->execute([$_SESSION['user_id']]);
                
                // 2. Add a cancellation record to track the cancellation event
                $planName = isset($subscription_info['subscription_type']) ? ucfirst($subscription_info['subscription_type']) : 'Premium';
                $description = "Cancelled $planName Plan Subscription";
                $amount = 0; // No charge for cancellation
                
                // First check which date column exists in the transactions table
                $dateColumn = 'created_at';
                $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
                while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
                    if ($column['Field'] === 'transaction_date') {
                        $dateColumn = 'transaction_date';
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO transactions 
                                      (user_id, amount, description, payment_method, status, $dateColumn) 
                                      VALUES (?, ?, ?, 'user', 'completed', NOW())");
                $stmt->execute([$_SESSION['user_id'], $amount, $description]);
            }
        } catch (PDOException $e) {
            // Log error but continue
            error_log('Error handling transactions during cancellation: ' . $e->getMessage());
        }
        
        // Update session variable
        $_SESSION['user_premium'] = false;
        
        // IMPORTANT: Do NOT create a new transaction for cancellation
        // Just log the activity without creating a transaction
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'activity_log'");
            if ($stmt->rowCount() > 0) {
                $details = "User cancelled their subscription";
                if ($subscription_info) {
                    $plan = isset($subscription_info['subscription_type']) ? $subscription_info['subscription_type'] : 
                           (isset($subscription_info['plan_name']) ? $subscription_info['plan_name'] : 'Premium');
                    $amount = isset($subscription_info['amount']) ? $subscription_info['amount'] : 
                             (isset($subscription_info['price']) ? $subscription_info['price'] : '0.00');
                    $details = "User cancelled subscription plan: {$plan} (₹{$amount})";
                }
                
                $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                      VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$_SESSION['user_id'], 'cancel', 'subscription', $_SESSION['user_id'], $details]);
            }
        } catch (PDOException $e) {
            // Ignore activity log errors
        }
        
        $message = "Your subscription has been cancelled successfully.";
    } catch (Exception $e) {
        $error = "Error cancelling subscription: " . $e->getMessage();
    }
}

// Get subscription details
try {
    // First check if user has subscription_status in users table
    $stmt = $pdo->prepare("SELECT subscription_status, is_premium FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && $user['subscription_status'] === 'active') {
        $has_active_subscription = true;
        
        // First check if there's a transaction record with the actual amount paid
        $actual_amount = null;
        $transaction_description = null;
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
            if ($stmt->rowCount() > 0) {
                // Check for transaction_date or created_at column
                $dateColumn = 'created_at';
                $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
                while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
                    if ($column['Field'] === 'transaction_date') {
                        $dateColumn = 'transaction_date';
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("
                    SELECT amount, description, $dateColumn as transaction_date FROM transactions 
                    WHERE user_id = ? AND status = 'completed' AND 
                          (description LIKE '%Plan Subscription%' OR description LIKE '%Premium%' OR description LIKE '%Basic%') AND
                          description NOT LIKE '%Cancelled%'
                    ORDER BY $dateColumn DESC LIMIT 1
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($transaction) {
                    $actual_amount = $transaction['amount'];
                    $transaction_description = $transaction['description'];
                    
                    // Extract plan name from transaction description
                    $plan_name = 'Premium Membership';
                    if (strpos($transaction_description, 'Basic') !== false) {
                        $plan_name = 'Basic Plan';
                    } else if (strpos($transaction_description, 'Premium') !== false) {
                        $plan_name = 'Premium Plan';
                    } else if (strpos($transaction_description, 'Annual') !== false) {
                        $plan_name = 'Annual Premium Plan';
                    }
                }
            }
        } catch (PDOException $e) {
            // Ignore transaction errors
        }
        
        // Set default plan info if no detailed subscription record exists
        $subscription_details = [
            'plan_name' => $plan_name ?? 'Premium Membership',
            'price' => $actual_amount ?? '999', // Use actual amount if available
            'status' => 'active',
            'created_at' => $transaction['transaction_date'] ?? date('Y-m-d H:i:s')
        ];
        
        // Set default end date to 1 year from now if not known
        $subscription_end_date = new DateTime();
        $subscription_end_date->modify('+1 year');
    }
    
    // Check for detailed subscription info in user_subscriptions table
    $stmt = $pdo->prepare("
        SELECT us.*, sp.name as plan_name, sp.price, sp.features
        FROM user_subscriptions us
        LEFT JOIN subscription_plans sp ON us.plan_id = sp.id
        WHERE us.user_id = ? AND us.status = 'active'
        ORDER BY us.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $detailed_subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no record found in user_subscriptions, check the subscriptions table
    if (!$detailed_subscription) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'subscriptions'");
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("
                    SELECT * FROM subscriptions
                    WHERE user_id = ? AND status = 'active'
                    ORDER BY created_at DESC
                    LIMIT 1
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $subscription_record = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($subscription_record) {
                    // Format subscription data to match expected structure
                    $detailed_subscription = [
                        'id' => $subscription_record['id'],
                        'user_id' => $subscription_record['user_id'],
                        'plan_name' => ucfirst($subscription_record['subscription_type']) . ' Plan',
                        'price' => $subscription_record['amount'],
                        'status' => $subscription_record['status'],
                        'created_at' => $subscription_record['created_at'],
                        'end_date' => $subscription_record['end_date']
                    ];
                }
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist
        }
    }
    
    if ($detailed_subscription) {
        $has_active_subscription = true;
        $subscription_details = $detailed_subscription;
        
        if (isset($detailed_subscription['end_date']) && $detailed_subscription['end_date']) {
            $subscription_end_date = new DateTime($detailed_subscription['end_date']);
        }
    }
    
} catch (PDOException $e) {
    $error = "Error retrieving subscription details: " . $e->getMessage();
}

// Get transaction history
$transactions = [];
try {
    // Check if transactions table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
    $hasTransactionsTable = ($stmt->rowCount() > 0);
    
    if ($hasTransactionsTable) {
        // Check for transaction_date or created_at column
        $dateColumn = 'created_at';
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            if ($column['Field'] === 'transaction_date') {
                $dateColumn = 'transaction_date';
                break;
            }
        }
        
        // Get subscription-related transactions
        $stmt = $pdo->prepare("
            SELECT * FROM transactions 
            WHERE user_id = ? AND 
                  (description LIKE '%subscription%' OR 
                   description LIKE '%premium%' OR 
                   description LIKE '%basic%')
            ORDER BY $dateColumn DESC
            LIMIT 10
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Ignore transaction errors
}

include 'components/header.php';
?>

<div class="bg-[#f8f9fa] min-h-screen">
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-center mb-2 text-gray-800 animate-fade-in">Manage Your Subscription</h1>
        <p class="text-center text-gray-600 mb-8 animate-fade-in">View and manage your premium membership details</p>
        
        <?php if ($message): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-md animate-fade-in" role="alert">
            <p><?php echo $message; ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-md animate-fade-in" role="alert">
            <p><?php echo $error; ?></p>
        </div>
        <?php endif; ?>
        
        <div class="bg-white rounded-xl p-6 shadow-lg mb-8 animate-fade-in">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">Subscription Details</h2>
            
            <?php if ($has_active_subscription): ?>
            <div class="mb-6">
                <div class="flex items-center mb-4">
                    <span class="material-icons text-yellow-500 mr-2">stars</span>
                    <h3 class="text-xl font-semibold text-gray-800">Active Subscription</h3>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <p class="text-gray-600 mb-2"><strong>Plan:</strong> <?php echo htmlspecialchars($subscription_details['plan_name']); ?></p>
                        <p class="text-gray-600 mb-2"><strong>Price:</strong> ₹<?php echo number_format($subscription_details['price'], 2); ?></p>
                        <p class="text-gray-600 mb-2"><strong>Status:</strong> 
                            <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                Active
                            </span>
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-2"><strong>Start Date:</strong> 
                            <?php 
                            if (isset($subscription_details['created_at'])) {
                                echo date('F j, Y', strtotime($subscription_details['created_at']));
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </p>
                        <p class="text-gray-600 mb-2"><strong>Expiry Date:</strong> 
                            <?php echo $subscription_end_date ? $subscription_end_date->format('F j, Y') : 'N/A'; ?>
                        </p>
                    </div>
                </div>
                
                <div class="border-t pt-6">
                    <h4 class="text-lg font-semibold mb-4 text-gray-800">Cancel Subscription</h4>
                    <p class="text-gray-600 mb-4">
                        If you cancel your subscription, you will lose access to premium features at the end of your current billing period.
                        You can resubscribe at any time.
                    </p>
                    <form method="post" onsubmit="return confirm('Are you sure you want to cancel your subscription? You will lose access to premium features.')">
                        <input type="hidden" name="action" value="cancel_subscription">
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                            Cancel Subscription
                        </button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <span class="material-icons text-gray-400 text-5xl mb-4">subscriptions_off</span>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">No Active Subscription</h3>
                <p class="text-gray-600 mb-6">You don't currently have an active subscription.</p>
                <a href="subscription.php" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                    View Subscription Plans
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($transactions)): ?>
        <div class="bg-white rounded-xl p-6 shadow-lg mb-8 animate-fade-in">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">Transaction History</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead>
                        <tr>
                            <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="py-3 px-4 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($transactions as $transaction): 
                            $status_class = '';
                            switch ($transaction['status']) {
                                case 'completed': $status_class = 'bg-green-100 text-green-800'; break;
                                case 'pending': $status_class = 'bg-yellow-100 text-yellow-800'; break;
                                case 'failed': $status_class = 'bg-red-100 text-red-800'; break;
                                case 'cancelled': $status_class = 'bg-gray-100 text-gray-800'; break;
                            }
                            
                            $dateField = isset($transaction['transaction_date']) ? 'transaction_date' : 'created_at';
                        ?>
                        <tr>
                            <td class="py-3 px-4 text-sm text-gray-500">
                                <?php echo date('M d, Y', strtotime($transaction[$dateField])); ?>
                            </td>
                            <td class="py-3 px-4 text-sm text-gray-500">
                                <?php echo htmlspecialchars($transaction['description']); ?>
                            </td>
                            <td class="py-3 px-4 text-sm text-gray-500">
                                ₹<?php echo number_format($transaction['amount'], 2); ?>
                            </td>
                            <td class="py-3 px-4 text-sm">
                                <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full <?php echo $status_class; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="text-center mt-8">
            <a href="subscription.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium">
                <span class="material-icons align-middle text-sm">arrow_back</span> 
                Back to Subscription Plans
            </a>
        </div>
    </div>
</div>

<?php include 'components/footer.php'; ?>
