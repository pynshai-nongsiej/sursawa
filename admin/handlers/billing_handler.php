<?php
// Include database configuration
require_once '../../db/config.php';

// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get the action from POST request
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add_transaction':
        // Add a new transaction
        try {
            // Validate required fields
            if (empty($_POST['user_id']) || empty($_POST['amount'])) {
                echo json_encode(['success' => false, 'message' => 'User ID and amount are required']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "INSERT INTO billing (user_id, transaction_id, amount, currency, payment_method, 
                    payment_status, subscription_tier, subscription_duration) 
                    VALUES (:user_id, :transaction_id, :amount, :currency, :payment_method, 
                    :payment_status, :subscription_tier, :subscription_duration)";
            
            $stmt = $pdo->prepare($sql);
            
            // Generate a transaction ID if not provided
            $transactionId = $_POST['transaction_id'] ?? 'TXN' . time() . rand(1000, 9999);
            
            // Bind parameters
            $stmt->bindParam(':user_id', $_POST['user_id']);
            $stmt->bindParam(':transaction_id', $transactionId);
            $stmt->bindParam(':amount', $_POST['amount']);
            $stmt->bindParam(':currency', $_POST['currency'] ?? 'INR');
            $stmt->bindParam(':payment_method', $_POST['payment_method'] ?? 'manual');
            $stmt->bindParam(':payment_status', $_POST['payment_status'] ?? 'completed');
            $stmt->bindParam(':subscription_tier', $_POST['subscription_tier'] ?? null);
            $stmt->bindParam(':subscription_duration', $_POST['subscription_duration'] ?? null);
            
            // Execute the statement
            $stmt->execute();
            
            // If this is a subscription payment and status is completed, update the user's subscription
            if ($_POST['subscription_tier'] && $_POST['payment_status'] === 'completed') {
                // Calculate expiry date based on duration (in months)
                $duration = (int)($_POST['subscription_duration'] ?? 1);
                $expiryDate = date('Y-m-d', strtotime("+{$duration} months"));
                
                // Update user subscription
                $updateSql = "UPDATE users SET 
                              subscription_tier = :tier, 
                              subscription_expiry = :expiry,
                              updated_at = NOW() 
                              WHERE id = :user_id";
                              
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->bindParam(':tier', $_POST['subscription_tier']);
                $updateStmt->bindParam(':expiry', $expiryDate);
                $updateStmt->bindParam(':user_id', $_POST['user_id']);
                $updateStmt->execute();
            }
            
            echo json_encode(['success' => true, 'message' => 'Transaction added successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update_status':
        // Update transaction status
        try {
            // Validate transaction ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
                break;
            }
            
            // Validate status
            $status = $_POST['status'] ?? '';
            if (!in_array($status, ['pending', 'completed', 'failed', 'refunded'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid status']);
                break;
            }
            
            // Get the current transaction details
            $getSql = "SELECT user_id, subscription_tier, subscription_duration, payment_status FROM billing WHERE id = :id";
            $getStmt = $pdo->prepare($getSql);
            $getStmt->bindParam(':id', $id);
            $getStmt->execute();
            $transaction = $getStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                echo json_encode(['success' => false, 'message' => 'Transaction not found']);
                break;
            }
            
            // Prepare the SQL statement to update the transaction
            $sql = "UPDATE billing SET payment_status = :status WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':status', $status);
            
            // Execute the statement
            $stmt->execute();
            
            // Handle subscription changes based on status change
            if ($transaction['subscription_tier'] && $transaction['user_id']) {
                // If status changed to completed, update user subscription
                if ($status === 'completed' && $transaction['payment_status'] !== 'completed') {
                    // Calculate expiry date based on duration (in months)
                    $duration = (int)($transaction['subscription_duration'] ?? 1);
                    $expiryDate = date('Y-m-d', strtotime("+{$duration} months"));
                    
                    // Update user subscription
                    $updateSql = "UPDATE users SET 
                                  subscription_tier = :tier, 
                                  subscription_expiry = :expiry,
                                  updated_at = NOW() 
                                  WHERE id = :user_id";
                                  
                    $updateStmt = $pdo->prepare($updateSql);
                    $updateStmt->bindParam(':tier', $transaction['subscription_tier']);
                    $updateStmt->bindParam(':expiry', $expiryDate);
                    $updateStmt->bindParam(':user_id', $transaction['user_id']);
                    $updateStmt->execute();
                }
                // If status changed from completed to something else, revert to free tier
                else if ($transaction['payment_status'] === 'completed' && $status !== 'completed') {
                    // Update user subscription to free
                    $updateSql = "UPDATE users SET 
                                  subscription_tier = 'free', 
                                  subscription_expiry = NULL,
                                  updated_at = NOW() 
                                  WHERE id = :user_id";
                                  
                    $updateStmt = $pdo->prepare($updateSql);
                    $updateStmt->bindParam(':user_id', $transaction['user_id']);
                    $updateStmt->execute();
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Transaction status updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single transaction by ID
        try {
            // Validate transaction ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "SELECT b.*, u.username, u.email 
                    FROM billing b 
                    JOIN users u ON b.user_id = u.id 
                    WHERE b.id = :id";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            
            // Execute the statement
            $stmt->execute();
            
            // Fetch the transaction
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($transaction) {
                echo json_encode(['success' => true, 'data' => $transaction]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Transaction not found']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_user_transactions':
        // Get all transactions for a specific user
        try {
            // Validate user ID
            $userId = $_POST['user_id'] ?? 0;
            if ($userId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "SELECT * FROM billing WHERE user_id = :user_id ORDER BY transaction_date DESC";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':user_id', $userId);
            
            // Execute the statement
            $stmt->execute();
            
            // Fetch all transactions
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $transactions]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_all':
        // Get all transactions
        try {
            // Prepare the SQL statement
            $sql = "SELECT b.*, u.username 
                    FROM billing b 
                    JOIN users u ON b.user_id = u.id 
                    ORDER BY b.transaction_date DESC";
            $stmt = $pdo->query($sql);
            
            // Fetch all transactions
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $transactions]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
