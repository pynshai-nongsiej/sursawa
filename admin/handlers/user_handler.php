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
    case 'update_status':
        // Update user status (active, suspended, banned)
        try {
            // Validate user ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            // Validate status
            $status = $_POST['status'] ?? '';
            if (!in_array($status, ['active', 'suspended', 'banned'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid status']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "UPDATE users SET account_status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':status', $status);
            
            // Execute the statement
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update_role':
        // Update user role
        try {
            // Validate user ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            // Validate role
            $role = $_POST['role'] ?? '';
            if (!in_array($role, ['user', 'artist', 'admin', 'moderator'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid role']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':role', $role);
            
            // Execute the statement
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'User role updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update_subscription':
        // Update user subscription
        try {
            // Validate user ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            // Validate subscription tier
            $tier = $_POST['subscription_tier'] ?? '';
            if (!in_array($tier, ['free', 'premium', 'pro'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid subscription tier']);
                break;
            }
            
            // Get expiry date (optional)
            $expiry = $_POST['subscription_expiry'] ?? null;
            
            // Prepare the SQL statement
            $sql = "UPDATE users SET subscription_tier = :tier";
            
            // Add expiry date if provided
            if ($expiry) {
                $sql .= ", subscription_expiry = :expiry";
            }
            
            $sql .= ", updated_at = NOW() WHERE id = :id";
            
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':tier', $tier);
            
            if ($expiry) {
                $stmt->bindParam(':expiry', $expiry);
            }
            
            // Execute the statement
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'User subscription updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single user by ID
        try {
            // Validate user ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "SELECT id, username, email, full_name, role, profile_image, bio, location, 
                    subscription_tier, subscription_expiry, last_login, account_status, 
                    email_verified, created_at, updated_at 
                    FROM users WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':id', $id);
            
            // Execute the statement
            $stmt->execute();
            
            // Fetch the user
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                echo json_encode(['success' => true, 'data' => $user]);
            } else {
                echo json_encode(['success' => false, 'message' => 'User not found']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_all':
        // Get all users
        try {
            // Prepare the SQL statement
            $sql = "SELECT id, username, email, full_name, role, subscription_tier, 
                    account_status, created_at 
                    FROM users ORDER BY id DESC";
            $stmt = $pdo->query($sql);
            
            // Fetch all users
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $users]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
