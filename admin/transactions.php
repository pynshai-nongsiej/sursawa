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
            case 'update_transaction':
                try {
                    $transactionId = (int)$_POST['transaction_id'];
                    $status = $_POST['status'];
                    $description = $_POST['description'];
                    
                    // Update transaction
                    $stmt = $pdo->prepare("UPDATE transactions SET status = ?, description = ? WHERE id = ?");
                    $stmt->execute([$status, $description, $transactionId]);
                    
                    // If transaction status is changed to completed and it's a subscription payment
                    // update the user's subscription status
                    if ($status === 'completed' && strpos(strtolower($description), 'subscription') !== false) {
                        // Get user ID from transaction
                        $stmt = $pdo->prepare("SELECT user_id FROM transactions WHERE id = ?");
                        $stmt->execute([$transactionId]);
                        $userId = $stmt->fetchColumn();
                        
                        if ($userId) {
                            // Update user subscription status
                            $stmt = $pdo->prepare("UPDATE users SET subscription_status = 'active', is_premium = 1 WHERE id = ?");
                            $stmt->execute([$userId]);
                        }
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'update', 'transaction', $transactionId, "Updated transaction status to: $status"]);
                    
                    $successMessage = "Transaction updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating transaction: " . $e->getMessage();
                }
                break;
                
            case 'delete_transaction':
                try {
                    $transactionId = (int)$_POST['transaction_id'];
                    
                    // Get transaction details before deletion for logging
                    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
                    $stmt->execute([$transactionId]);
                    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($transaction) {
                        // Check if this is a subscription-related transaction
                        $description = strtolower($transaction['description']);
                        $isSubscriptionTransaction = (strpos($description, 'subscription') !== false || 
                                                    strpos($description, 'basic') !== false || 
                                                    strpos($description, 'premium') !== false);
                        
                        // Delete transaction
                        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
                        $stmt->execute([$transactionId]);
                        
                        // Log activity
                        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                               VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], 'delete', 'transaction', $transactionId, 
                                        "Deleted transaction: {$transaction['description']} (₹{$transaction['amount']})"]);
                        
                        $successMessage = "Transaction deleted successfully! Analytics will be updated automatically.";
                    } else {
                        $errorMessage = "Transaction not found.";
                    }
                } catch (Exception $e) {
                    $errorMessage = "Error deleting transaction: " . $e->getMessage();
                }
                break;
        }
    }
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
        $hasTransactionsTable = true;
    } catch (PDOException $e) {
        $errorMessage = "Error creating transactions table: " . $e->getMessage();
    }
}

// Check if activity_log table exists
$hasActivityLogTable = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'activity_log'");
    $hasActivityLogTable = ($stmt->rowCount() > 0);
} catch (PDOException $e) {
    // Table doesn't exist
    $hasActivityLogTable = false;
}

// Create activity_log table if it doesn't exist
if (!$hasActivityLogTable) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            action VARCHAR(50) NOT NULL,
            entity_type VARCHAR(50) NOT NULL,
            entity_id INT(11) NOT NULL,
            details TEXT,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            CONSTRAINT activity_log_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (PDOException $e) {
        $errorMessage = "Error creating activity_log table: " . $e->getMessage();
    }
}

// Get all transactions with user info
$transactions = [];
if ($hasTransactionsTable) {
    try {
        // Apply filters if provided
        $whereClause = "";
        $params = [];
        
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $whereClause .= "t.status = ? AND ";
            $params[] = $_GET['status'];
        }
        
        if (isset($_GET['payment_method']) && !empty($_GET['payment_method'])) {
            $whereClause .= "t.payment_method = ? AND ";
            $params[] = $_GET['payment_method'];
        }
        
        if (isset($_GET['user_id']) && !empty($_GET['user_id'])) {
            $whereClause .= "t.user_id = ? AND ";
            $params[] = $_GET['user_id'];
        }
        
        // Check if transactions table has transaction_date or created_at column
        $dateColumn = 'created_at';
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            if ($column['Field'] === 'transaction_date') {
                $dateColumn = 'transaction_date';
                break;
            }
        }
        
        if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
            $whereClause .= "DATE(t.$dateColumn) >= ? AND ";
            $params[] = $_GET['date_from'];
        }
        
        if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
            $whereClause .= "DATE(t.$dateColumn) <= ? AND ";
            $params[] = $_GET['date_to'];
        }
        
        // Remove trailing "AND" if filters were applied
        if (!empty($whereClause)) {
            $whereClause = "WHERE " . substr($whereClause, 0, -5);
        }
        
        $query = "SELECT t.*, u.username, u.email 
                 FROM transactions t
                 JOIN users u ON t.user_id = u.id
                 $whereClause
                 ORDER BY t.$dateColumn DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate totals
        $query = "SELECT 
                    COUNT(*) as total_count,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_completed,
                    SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
                    SUM(CASE WHEN status = 'failed' THEN amount ELSE 0 END) as total_failed,
                    SUM(CASE WHEN status = 'cancelled' THEN amount ELSE 0 END) as total_cancelled
                 FROM transactions t
                 $whereClause";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $errorMessage = "Error fetching transactions: " . $e->getMessage();
        $transactions = [];
        $totals = ['total_count' => 0, 'total_completed' => 0, 'total_pending' => 0, 'total_failed' => 0, 'total_cancelled' => 0];
    }
} else {
    $totals = ['total_count' => 0, 'total_completed' => 0, 'total_pending' => 0, 'total_failed' => 0, 'total_cancelled' => 0];
}

// Get all users for filter dropdown
try {
    $stmt = $pdo->query("SELECT id, username, email FROM users ORDER BY username ASC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error fetching users: " . $e->getMessage();
    $users = [];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Transaction Management</h1>
        <div>
            <a href="subscription_management.php" class="btn btn-primary">
                <i class="fas fa-crown me-2"></i> Subscription Management
            </a>
            <a href="reports.php?type=transactions" class="btn btn-outline-primary ms-2">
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
    
    <!-- Transaction Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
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

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Completed Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($totals['total_completed'] ?? 0, 2); ?></div>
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
                                Pending Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($totals['total_pending'] ?? 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Failed/Cancelled</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format(($totals['total_failed'] ?? 0) + ($totals['total_cancelled'] ?? 0), 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Transactions</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="completed" <?php echo isset($_GET['status']) && $_GET['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="pending" <?php echo isset($_GET['status']) && $_GET['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="failed" <?php echo isset($_GET['status']) && $_GET['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="cancelled" <?php echo isset($_GET['status']) && $_GET['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label for="payment_method" class="form-label">Payment Method</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="">All Methods</option>
                        <option value="admin" <?php echo isset($_GET['payment_method']) && $_GET['payment_method'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="paytm" <?php echo isset($_GET['payment_method']) && $_GET['payment_method'] === 'paytm' ? 'selected' : ''; ?>>Paytm</option>
                        <option value="upi" <?php echo isset($_GET['payment_method']) && $_GET['payment_method'] === 'upi' ? 'selected' : ''; ?>>UPI</option>
                        <option value="credit_card" <?php echo isset($_GET['payment_method']) && $_GET['payment_method'] === 'credit_card' ? 'selected' : ''; ?>>Credit Card</option>
                        <option value="bank_transfer" <?php echo isset($_GET['payment_method']) && $_GET['payment_method'] === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label for="user_id" class="form-label">User</label>
                    <select class="form-select" id="user_id" name="user_id">
                        <option value="">All Users</option>
                        <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo isset($_GET['user_id']) && $_GET['user_id'] == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['username']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label for="date_from" class="form-label">Date From</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="date_to" class="form-label">Date To</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $_GET['date_to'] ?? ''; ?>">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="transactions.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Transactions Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">All Transactions</h6>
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
                            <td>
                                <?php echo htmlspecialchars($transaction['username']); ?>
                                <small class="d-block text-muted"><?php echo htmlspecialchars($transaction['email']); ?></small>
                            </td>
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
                            <td>
                                <button type="button" class="btn btn-sm btn-primary edit-transaction" 
                                        data-id="<?php echo $transaction['id']; ?>"
                                        data-description="<?php echo htmlspecialchars($transaction['description']); ?>"
                                        data-status="<?php echo $transaction['status']; ?>"
                                        data-bs-toggle="modal" data-bs-target="#editTransactionModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger delete-transaction"
                                        data-id="<?php echo $transaction['id']; ?>"
                                        data-description="<?php echo htmlspecialchars($transaction['description']); ?>"
                                        data-amount="<?php echo number_format($transaction['amount'], 2); ?>"
                                        data-bs-toggle="modal" data-bs-target="#deleteTransactionModal">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No transactions found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Transaction Modal -->
<div class="modal fade" id="editTransactionModal" tabindex="-1" aria-labelledby="editTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editTransactionModalLabel">Edit Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_transaction">
                    <input type="hidden" id="edit_transaction_id" name="transaction_id" value="">
                    
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="edit_description" name="description" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Status</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Failed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Transaction Modal -->
<div class="modal fade" id="deleteTransactionModal" tabindex="-1" aria-labelledby="deleteTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTransactionModalLabel">Delete Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_transaction">
                    <input type="hidden" id="delete_transaction_id" name="transaction_id" value="">
                    
                    <p>Are you sure you want to delete this transaction?</p>
                    <p><strong>Description:</strong> <span id="delete_transaction_description"></span></p>
                    <p><strong>Amount:</strong> ₹<span id="delete_transaction_amount"></span></p>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i> This action cannot be undone.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Transaction</button>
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
            order: [[6, 'desc']] // Sort by date column (index 6) in descending order
        });
    }
    
    // Handle Edit Transaction button clicks
    const editButtons = document.querySelectorAll('.edit-transaction');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const description = this.getAttribute('data-description');
            const status = this.getAttribute('data-status');
            
            document.getElementById('edit_transaction_id').value = id;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_status').value = status;
        });
    });
    
    // Handle Delete Transaction button clicks
    const deleteButtons = document.querySelectorAll('.delete-transaction');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const description = this.getAttribute('data-description');
            const amount = this.getAttribute('data-amount');
            
            document.getElementById('delete_transaction_id').value = id;
            document.getElementById('delete_transaction_description').textContent = description;
            document.getElementById('delete_transaction_amount').textContent = amount;
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
