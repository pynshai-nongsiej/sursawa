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

// Check if user_id is provided
if (!isset($_GET['user_id']) || empty($_GET['user_id'])) {
    header("Location: subscription_management.php");
    exit;
}

$userId = (int)$_GET['user_id'];

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Handle different actions
        switch ($_POST['action']) {
            case 'delete_transaction':
                try {
                    $transactionId = (int)$_POST['transaction_id'];
                    
                    // Get transaction details before deleting for logging
                    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
                    $stmt->execute([$transactionId, $userId]);
                    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($transaction) {
                        // Check if this is a subscription-related transaction
                        $description = strtolower($transaction['description']);
                        $isSubscriptionTransaction = (strpos($description, 'subscription') !== false || 
                                                    strpos($description, 'basic') !== false || 
                                                    strpos($description, 'premium') !== false);
                        
                        // Delete the transaction
                        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
                        $stmt->execute([$transactionId, $userId]);
                        
                        // Log activity
                        try {
                            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                                VALUES (?, ?, ?, ?, ?, NOW())");
                            $stmt->execute([$_SESSION['user_id'], 'delete', 'transaction', $transactionId, 
                                "Deleted transaction: {$transaction['description']} (₹{$transaction['amount']})"]);
                        } catch (PDOException $e) {
                            // Ignore activity log errors
                        }
                        
                        $successMessage = "Transaction deleted successfully! Analytics will be updated automatically.";
                    } else {
                        $errorMessage = "Transaction not found or you don't have permission to delete it.";
                    }
                } catch (Exception $e) {
                    $errorMessage = "Error deleting transaction: " . $e->getMessage();
                }
                break;
            case 'add_transaction':
                try {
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
                    $stmt->execute([$_SESSION['user_id'], 'create', 'transaction', $pdo->lastInsertId(), "Added transaction for user #$userId: $description"]);
                    
                    $successMessage = "Transaction added successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error adding transaction: " . $e->getMessage();
                }
                break;
                
            case 'update_subscription':
                try {
                    $status = $_POST['subscription_status'];
                    $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 0;
                    
                    // Update subscription status
                    $stmt = $pdo->prepare("UPDATE users SET subscription_status = ? WHERE id = ?");
                    $stmt->execute([$status, $userId]);
                    
                    // Update is_premium for backward compatibility
                    $isPremium = ($status === 'active') ? 1 : 0;
                    $stmt = $pdo->prepare("UPDATE users SET is_premium = ? WHERE id = ?");
                    $stmt->execute([$isPremium, $userId]);
                    
                    // If setting to active, add a transaction record
                    if ($status === 'active' && $duration > 0) {
                        $amount = 0;
                        $description = "";
                        
                        // Set amount and description based on duration
                        switch ($duration) {
                            case 1:
                                $amount = 99;
                                $description = "1 Month Premium Subscription";
                                break;
                            case 3:
                                $amount = 249;
                                $description = "3 Month Premium Subscription";
                                break;
                            case 6:
                                $amount = 499;
                                $description = "6 Month Premium Subscription";
                                break;
                            case 12:
                                $amount = 899;
                                $description = "12 Month Premium Subscription";
                                break;
                        }
                        
                        if ($amount > 0) {
                            // Add transaction
                            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description, payment_method, status) 
                                                  VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$userId, $amount, $description, 'admin', 'completed']);
                        }
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'update', 'subscription', $userId, "Updated subscription status to: $status"]);
                    
                    $successMessage = "Subscription status updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating subscription: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header("Location: subscription_management.php");
        exit;
    }
} catch (PDOException $e) {
    $errorMessage = "Error fetching user details: " . $e->getMessage();
    header("Location: subscription_management.php");
    exit;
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

// Create transactions table if it doesn't exist
if (!$hasTransactionsTable) {
    try {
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
        $hasTransactionsTable = true;
    } catch (PDOException $e) {
        $errorMessage = "Error creating transactions table: " . $e->getMessage();
    }
}

// Get user transactions
$transactions = [];
if ($hasTransactionsTable) {
    try {
        // Check if transactions table has transaction_date or created_at column
        $dateColumn = 'transaction_date';
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        $hasTransactionDate = false;
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            if ($column['Field'] === 'transaction_date') {
                $hasTransactionDate = true;
                break;
            } else if ($column['Field'] === 'created_at') {
                $dateColumn = 'created_at';
                break;
            }
        }
        
        // If neither column exists, add transaction_date column
        if (!$hasTransactionDate && $dateColumn !== 'created_at') {
            $pdo->exec("ALTER TABLE transactions ADD COLUMN transaction_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
        }
        
        // Get all transactions for this user with proper sorting
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY $dateColumn DESC");
        $stmt->execute([$userId]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Make sure transaction_date is available in each transaction
        foreach ($transactions as &$transaction) {
            if (!isset($transaction['transaction_date']) && isset($transaction[$dateColumn])) {
                $transaction['transaction_date'] = $transaction[$dateColumn];
            } else if (!isset($transaction['transaction_date'])) {
                $transaction['transaction_date'] = date('Y-m-d H:i:s');
            }
        }
        
        // Calculate totals with proper handling of NULL values
        $stmt = $pdo->prepare("SELECT 
                                COUNT(*) as total_count,
                                COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) as total_completed,
                                COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as total_pending
                              FROM transactions 
                              WHERE user_id = ?");
        $stmt->execute([$userId]);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Ensure totals are numeric values
        $totals['total_completed'] = floatval($totals['total_completed']);
        $totals['total_pending'] = floatval($totals['total_pending']);
        $totals['total_count'] = intval($totals['total_count']);
        
    } catch (PDOException $e) {
        $errorMessage = "Error fetching transactions: " . $e->getMessage();
        $transactions = [];
        $totals = ['total_count' => 0, 'total_completed' => 0, 'total_pending' => 0];
    }
} else {
    $totals = ['total_count' => 0, 'total_completed' => 0, 'total_pending' => 0];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">User Transactions: <?php echo htmlspecialchars($user['username']); ?></h1>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                <i class="fas fa-plus me-2"></i> Add Transaction
            </button>
            <a href="subscription_management.php" class="btn btn-outline-secondary ms-2">
                <i class="fas fa-arrow-left me-2"></i> Back to Subscriptions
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
    
    <!-- User Details Card -->
    <div class="row mb-4">
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">User Details</h6>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editSubscriptionModal">
                        <i class="fas fa-edit me-1"></i> Edit Subscription
                    </button>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Subscription Status:</strong> 
                        <span class="badge <?php 
                            switch ($user['subscription_status'] ?? 'none') {
                                case 'active': echo 'bg-success'; break;
                                case 'expired': echo 'bg-warning'; break;
                                case 'cancelled': echo 'bg-danger'; break;
                                default: echo 'bg-secondary'; break;
                            }
                        ?>">
                            <?php echo ucfirst($user['subscription_status'] ?? 'none'); ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <strong>Premium Status:</strong> 
                        <span class="badge <?php echo $user['is_premium'] ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo $user['is_premium'] ? 'Yes' : 'No'; ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <strong>Join Date:</strong> <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Transactions</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totals['total_count']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-list fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Total Spent</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($totals['total_completed'] ?? 0, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Pending Payments</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($totals['total_pending'] ?? 0, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Transactions Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Transaction History</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="transactionsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): 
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
                            <td>₹<?php echo number_format($transaction['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                            <td><?php echo ucfirst($transaction['payment_method']); ?></td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                            <td>
                                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this transaction?')">
                                    <input type="hidden" name="action" value="delete_transaction">
                                    <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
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

<!-- Add Transaction Modal -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-labelledby="addTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTransactionModalLabel">Add Transaction for <?php echo htmlspecialchars($user['username']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_transaction">
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount (u20b9)</label>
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

<!-- Edit Subscription Modal -->
<div class="modal fade" id="editSubscriptionModal" tabindex="-1" aria-labelledby="editSubscriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubscriptionModalLabel">Edit Subscription for <?php echo htmlspecialchars($user['username']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_subscription">
                    
                    <div class="mb-3">
                        <label for="subscription_status" class="form-label">Subscription Status</label>
                        <select class="form-select" id="subscription_status" name="subscription_status" required>
                            <option value="none" <?php echo ($user['subscription_status'] ?? 'none') === 'none' ? 'selected' : ''; ?>>None</option>
                            <option value="active" <?php echo ($user['subscription_status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="expired" <?php echo ($user['subscription_status'] ?? '') === 'expired' ? 'selected' : ''; ?>>Expired</option>
                            <option value="cancelled" <?php echo ($user['subscription_status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div id="durationContainer" class="mb-3" style="display: none;">
                        <label for="duration" class="form-label">Subscription Duration</label>
                        <select class="form-select" id="duration" name="duration">
                            <option value="0">Select Duration</option>
                            <option value="1">1 Month (₹99)</option>
                            <option value="3">3 Months (₹249)</option>
                            <option value="6">6 Months (₹499)</option>
                            <option value="12">12 Months (₹899)</option>
                        </select>
                        <small class="form-text text-muted">This will create a transaction record for the selected duration.</small>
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

<!-- JavaScript for handling modals -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables if available
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#transactionsTable').DataTable({
            order: [[5, 'desc']] // Sort by date column (index 5) in descending order
        });
    }
    
    // Show/hide duration field based on subscription status
    const subscriptionStatus = document.getElementById('subscription_status');
    const durationContainer = document.getElementById('durationContainer');
    
    function toggleDurationField() {
        if (subscriptionStatus.value === 'active') {
            durationContainer.style.display = 'block';
        } else {
            durationContainer.style.display = 'none';
        }
    }
    
    // Initial check
    toggleDurationField();
    
    // Add event listener
    subscriptionStatus.addEventListener('change', toggleDurationField);
});
</script>

<?php include 'includes/footer.php'; ?>
