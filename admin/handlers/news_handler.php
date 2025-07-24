<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/NotificationManager.php';

// Set header to JSON
header('Content-Type: application/json');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Include database configuration
$configFile = __DIR__ . '/../../db/config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database configuration not found']);
    exit;
}

require_once $configFile;

// Check if PDO connection is available
if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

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
        // Get all news articles with author names
        try {
            $sql = "SELECT n.id, n.title, n.author, n.status, n.views, n.created_at, n.updated_at, 
                           u.username as author_name, u.profile_image as author_image 
                    FROM news n 
                    LEFT JOIN users u ON n.user_id = u.id 
                    ORDER BY n.id DESC";
            $stmt = $pdo->query($sql);
            if ($stmt === false) {
                $error = $pdo->errorInfo();
                throw new Exception("Query failed: " . ($error[2] ?? 'Unknown error'));
            }
            $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true, 
                'data' => $news,
                'debug' => [
                    'query' => $sql,
                    'columns' => $news ? array_keys($news[0]) : []
                ]
            ]);
        } catch (Exception $e) {
            error_log("Error in get_all: " . $e->getMessage());
            echo json_encode([
                'success' => false, 
                'message' => 'Failed to fetch news data',
                'error' => $e->getMessage()
            ]);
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
            $sql = "SELECT n.*, u.username as author_name, u.profile_image as author_image 
                    FROM news n 
                    LEFT JOIN users u ON n.user_id = u.id 
                    WHERE n.id = :id";
            $stmt = $pdo->prepare($sql);
            
            if (!$stmt) {
                $error = $pdo->errorInfo();
                throw new Exception("Prepare failed: " . ($error[2] ?? 'Unknown error'));
            }
            
            $result = $stmt->execute(['id' => $id]);
            
            if ($result === false) {
                $error = $stmt->errorInfo();
                throw new Exception("Execute failed: " . ($error[2] ?? 'Unknown error'));
            }
            
            $news = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$news) {
                throw new Exception('Article not found');
            }
            
            echo json_encode([
                'success' => true, 
                'data' => $news,
                'debug' => [
                    'query' => $sql,
                    'params' => ['id' => $id],
                    'columns' => array_keys($news)
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Error in get_one: " . $e->getMessage());
            echo json_encode([
                'success' => false, 
                'message' => 'Failed to fetch article',
                'error' => $e->getMessage()
            ]);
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
            
            $datePublished = !empty($_POST['date_published']) ? date('Y-m-d H:i:s', strtotime($_POST['date_published'])) : date('Y-m-d H:i:s');
            
            $sql = "INSERT INTO news (title, author, content, user_id, image, status, date_published, created_at, updated_at) 
                    VALUES (:title, :author, :content, :user_id, :image, :status, :date_published, NOW(), NOW())";
            $stmt = $pdo->prepare($sql);
            
            $result = $stmt->execute([
                'title' => $title,
                'author' => $author,
                'content' => $formattedContent,
                'user_id' => $_SESSION['user_id'],
                'image' => $image,
                'status' => $status,
                'date_published' => $datePublished
            ]);
            
            if ($result) {
                $newId = $pdo->lastInsertId();
                
                // Create a notification for the new article if it's published
                if ($status === 'published') {
                    try {
                        error_log("Attempting to create notification for article ID: $newId");
                        $notificationManager = new NotificationManager($pdo);
                        $result = $notificationManager->createNewsNotification(
                            $title,  // Don't add prefix here, let the method handle it
                            substr(strip_tags($formattedContent), 0, 150) . '...',
                            $newId,
                            true,  // is_active
                            true,  // is_sticky
                            7      // daysActive
                        );
                        error_log("Notification creation result: " . ($result ? "Success (ID: $result)" : "Failed"));
                    } catch (Exception $e) {
                        // Log error but don't fail the article creation
                        $errorMsg = "Failed to create notification for article $newId: " . $e->getMessage();
                        error_log($errorMsg);
                        error_log("Stack trace: " . $e->getTraceAsString());
                    }
                }
                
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
            
            $datePublished = !empty($_POST['date_published']) ? date('Y-m-d H:i:s', strtotime($_POST['date_published'])) : date('Y-m-d H:i:s');
            
            $sql = "UPDATE news SET 
                    title = :title, 
                    author = :author,
                    content = :content, 
                    image = :image, 
                    status = :status, 
                    user_id = :user_id,
                    updated_by = :updated_by,
                    date_published = :date_published,
                    updated_at = NOW() 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            
            $result = $stmt->execute([
                'id' => $id,
                'title' => $title,
                'author' => $author,
                'content' => $formattedContent,
                'image' => $image,
                'status' => $status,
                'user_id' => $_SESSION['user_id'],
                'updated_by' => $_SESSION['user_id'],
                'date_published' => $datePublished
            ]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Article updated successfully']);
            } else {
                $errorInfo = $stmt->errorInfo();
                error_log("Database error: " . print_r($errorInfo, true));
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to update article',
                    'error' => [
                        'code' => $errorInfo[0],
                        'message' => $errorInfo[2]
                    ]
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
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid article ID']);
            exit;
        }
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related data first (if tables exist)
            $tablesToClean = [
                'news_comments' => 'article_id',
                'news_likes' => 'article_id',
                'news_shares' => 'article_id',
                'news_views' => 'article_id'
            ];
            
            foreach ($tablesToClean as $table => $column) {
                try {
                    $sql = "DELETE FROM `$table` WHERE `$column` = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['id' => $id]);
                } catch (PDOException $e) {
                    // Log but don't fail if related tables don't exist
                    error_log("Warning: Could not clean related data from $table: " . $e->getMessage());
                }
            }
            
            // Delete the article itself
            $sqlArticle = "DELETE FROM `news` WHERE `id` = :id";
            $stmtArticle = $pdo->prepare($sqlArticle);
            $result = $stmtArticle->execute(['id' => $id]);
            
            if ($result && $stmtArticle->rowCount() > 0) {
                $pdo->commit();
                echo json_encode([
                    'success' => true, 
                    'message' => 'Article deleted successfully',
                    'id' => $id
                ]);
            } else {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode([
                    'success' => false, 
                    'message' => 'Article not found or already deleted',
                    'id' => $id
                ]);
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
