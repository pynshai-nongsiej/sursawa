<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Include database configuration
require_once '../../db/config.php';

// Set header to JSON
header('Content-Type: application/json');

// Get the action from POST data
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Handle different actions
switch ($action) {
    case 'get_all':
        // Get all comments
        try {
            $sql = "SELECT c.id, c.comment, c.author_name, c.status, c.created_at, n.title as article_title, n.id as article_id 
                   FROM news_comments c 
                   JOIN news n ON c.article_id = n.id 
                   ORDER BY c.created_at DESC";
            $stmt = $pdo->query($sql);
            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $comments]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single comment
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            break;
        }
        
        try {
            $sql = "SELECT c.*, n.title as article_title, n.id as article_id 
                   FROM news_comments c 
                   JOIN news n ON c.article_id = n.id 
                   WHERE c.id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$comment) {
                echo json_encode(['success' => false, 'message' => 'Comment not found']);
                break;
            }
            
            echo json_encode(['success' => true, 'data' => $comment]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'approve':
        // Approve a comment
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            break;
        }
        
        try {
            $sql = "UPDATE news_comments SET status = 'approved' WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(['id' => $id]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Comment approved successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to approve comment']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'spam':
        // Mark a comment as spam
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            break;
        }
        
        try {
            $sql = "UPDATE news_comments SET status = 'spam' WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(['id' => $id]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Comment marked as spam']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to mark comment as spam']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Delete a comment
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            break;
        }
        
        try {
            // First update any child comments to have null parent_id
            $sqlUpdate = "UPDATE news_comments SET parent_id = NULL WHERE parent_id = :id";
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute(['id' => $id]);
            
            // Then delete the comment
            $sqlDelete = "DELETE FROM news_comments WHERE id = :id";
            $stmtDelete = $pdo->prepare($sqlDelete);
            $result = $stmtDelete->execute(['id' => $id]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Comment deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete comment']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_pending':
        // Get pending comments
        try {
            $sql = "SELECT c.id, c.comment, c.author_name, c.created_at, n.title as article_title, n.id as article_id 
                   FROM news_comments c 
                   JOIN news n ON c.article_id = n.id 
                   WHERE c.status = 'pending'
                   ORDER BY c.created_at DESC";
            $stmt = $pdo->query($sql);
            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $comments]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
