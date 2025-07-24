<?php
// Include database configuration
require_once '../../db/config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Set header to JSON
header('Content-Type: application/json');

/**
 * Format content to ensure proper paragraph formatting
 * Removes HTML tags and formats paragraphs properly
 *
 * @param string $content The content to format
 * @return string The formatted content
 */
function formatContent($content) {
    // Strip HTML tags except for allowed ones
    $content = strip_tags($content, '<a><strong><em><u><br>');
    
    // Split content by double newlines to identify paragraphs
    $paragraphs = preg_split('/\r\n\r\n|\n\n|\r\r/', $content);
    
    // Format each paragraph
    $formattedContent = '';
    foreach ($paragraphs as $paragraph) {
        if (trim($paragraph) !== '') {
            // Replace single newlines with <br> tags
            $paragraph = str_replace(array("\r\n", "\n", "\r"), "<br>", $paragraph);
            $formattedContent .= "<p>" . trim($paragraph) . "</p>\n";
        }
    }
    
    return $formattedContent;
}

// Get the action from POST data
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Handle different actions
switch ($action) {
    case 'get_all':
        // Get all news articles
        try {
            $sql = "SELECT id, title, author, date_published, status FROM news ORDER BY id DESC";
            $stmt = $pdo->query($sql);
            $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $news]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single news article
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid article ID']);
            break;
        }
        
        try {
            $sql = "SELECT * FROM news WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $news = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$news) {
                echo json_encode(['success' => false, 'message' => 'Article not found']);
                break;
            }
            
            echo json_encode(['success' => true, 'data' => $news]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'add':
        // Add a new news article
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $author = isset($_POST['author']) ? trim($_POST['author']) : '';
        $image = isset($_POST['image']) ? trim($_POST['image']) : '';
        $status = isset($_POST['status']) ? trim($_POST['status']) : 'published';
        
        // Validate required fields
        if (empty($title) || empty($content) || empty($author)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            break;
        }
        
        try {
            // Format content with proper paragraphs
            $formattedContent = formatContent($content);
            
            $sql = "INSERT INTO news (title, content, author, image, status, date_published, created_at, updated_at) 
                    VALUES (:title, :content, :author, :image, :status, NOW(), NOW(), NOW())";
            $stmt = $pdo->prepare($sql);
            
            $result = $stmt->execute([
                'title' => $title,
                'content' => $formattedContent,
                'author' => $author,
                'image' => $image,
                'status' => $status
            ]);
            
            if ($result) {
                $newId = $pdo->lastInsertId();
                echo json_encode([
                    'success' => true, 
                    'message' => 'Article added successfully', 
                    'id' => $newId
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to add article: ' . implode(', ', $stmt->errorInfo())
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update':
        // Update an existing news article
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $author = isset($_POST['author']) ? trim($_POST['author']) : '';
        $image = isset($_POST['image']) ? trim($_POST['image']) : '';
        $status = isset($_POST['status']) ? trim($_POST['status']) : 'published';
        
        // Validate required fields
        if ($id <= 0 || empty($title) || empty($content) || empty($author)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            break;
        }
        
        try {
            // Format content with proper paragraphs
            $formattedContent = formatContent($content);
            
            $sql = "UPDATE news SET 
                    title = :title, 
                    content = :content, 
                    author = :author, 
                    image = :image, 
                    status = :status, 
                    updated_at = NOW() 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            $result = $stmt->execute([
                'id' => $id,
                'title' => $title,
                'content' => $formattedContent,
                'author' => $author,
                'image' => $image,
                'status' => $status
            ]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Article updated successfully']);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to update article: ' . implode(', ', $stmt->errorInfo())
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Delete a news article
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid article ID']);
            break;
        }
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related comments first
            $sqlComments = "DELETE FROM news_comments WHERE article_id = :id";
            $stmtComments = $pdo->prepare($sqlComments);
            $stmtComments->execute(['id' => $id]);
            
            // Delete related likes
            $sqlLikes = "DELETE FROM news_likes WHERE article_id = :id";
            $stmtLikes = $pdo->prepare($sqlLikes);
            $stmtLikes->execute(['id' => $id]);
            
            // Delete related shares
            $sqlShares = "DELETE FROM news_shares WHERE article_id = :id";
            $stmtShares = $pdo->prepare($sqlShares);
            $stmtShares->execute(['id' => $id]);
            
            // Delete related views
            $sqlViews = "DELETE FROM news_views WHERE article_id = :id";
            $stmtViews = $pdo->prepare($sqlViews);
            $stmtViews->execute(['id' => $id]);
            
            // Delete the article itself
            $sqlArticle = "DELETE FROM news WHERE id = :id";
            $stmtArticle = $pdo->prepare($sqlArticle);
            $result = $stmtArticle->execute(['id' => $id]);
            
            if ($result) {
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Article deleted successfully']);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Failed to delete article']);
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
