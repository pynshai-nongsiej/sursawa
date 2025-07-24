<?php
// Include database configuration
require_once __DIR__ . '/../../db/config.php';
require_once __DIR__ . '/../../includes/NotificationManager.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Return error response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

// Set content type to JSON
header('Content-Type: application/json');

// Handle different actions
$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'get':
        getNews();
        break;
    case 'list':
        listNews();
        break;
    case 'add':
        addNews();
        break;
    case 'update':
        updateNews();
        break;
    case 'delete':
        deleteNews();
        break;
    default:
        // Return error for invalid action
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action specified.'
        ]);
        break;
}

/**
 * Get a single news article by ID
 */
function getNews() {
    global $pdo;
    
    $id = $_REQUEST['id'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'News ID is required.'
        ]);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $news = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($news) {
            echo json_encode([
                'success' => true,
                'data' => $news
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'News article not found.'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * List all news articles
 */
function listNews() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM news ORDER BY created_at DESC");
        $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $news
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Add a new news article
 */
function addNews() {
    global $pdo;
    
    // Get form data
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $author = $_POST['author'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $date_published = $_POST['date_published'] ?? date('Y-m-d H:i:s');
    
    // Validate required fields
    if (empty($title)) {
        echo json_encode([
            'success' => false,
            'message' => 'News title is required.'
        ]);
        return;
    }
    
    if (empty($content)) {
        echo json_encode([
            'success' => false,
            'message' => 'News content is required.'
        ]);
        return;
    }
    
    if (empty($author)) {
        echo json_encode([
            'success' => false,
            'message' => 'Author is required.'
        ]);
        return;
    }
    
    // Format content if needed (convert newlines to paragraphs)
    if (strpos($content, '<p>') === false) {
        $content = formatContent($content);
    }
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = __DIR__ . '/../../uploads/news/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image = 'uploads/news/' . $file_name;
        }
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert news
        $sql = "INSERT INTO news (
            title, content, author, image, status, date_published, created_by, updated_by
        ) VALUES (
            :title, :content, :author, :image, :status, :date_published, :created_by, :created_by
        )";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            'title' => $title,
            'content' => $content,
            'author' => $author,
            'image' => $image,
            'status' => $status,
            'date_published' => $date_published,
            'created_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            $news_id = $pdo->lastInsertId();
            
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'create', 'news', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $news_id,
                'details' => "Created news article: {$title}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Create notification if article is published
            if ($status === 'published') {
                try {
                    $notificationManager = new NotificationManager($pdo);
                    $notificationManager->createNewsNotification(
                        $title,
                        substr(strip_tags($content), 0, 150) . '...',
                        $news_id,
                        true,  // is_active
                        true,  // is_sticky
                        7      // daysActive
                    );
                    error_log("Successfully created notification for published article ID: $news_id");
                } catch (Exception $e) {
                    // Log any notification errors but don't fail the article creation
                    error_log("Error creating notification for article $news_id: " . $e->getMessage());
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'News article added successfully.',
                'id' => $news_id
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to add news article.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Update an existing news article
 */
function updateNews() {
    global $pdo;
    
    // Get form data
    $id = $_POST['id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $author = $_POST['author'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $date_published = $_POST['date_published'] ?? null;
    
    // Validate required fields
    if (empty($id)) {
        echo json_encode([
            'success' => false,
            'message' => 'News ID is required.'
        ]);
        return;
    }
    
    if (empty($title)) {
        echo json_encode([
            'success' => false,
            'message' => 'News title is required.'
        ]);
        return;
    }
    
    if (empty($content)) {
        echo json_encode([
            'success' => false,
            'message' => 'News content is required.'
        ]);
        return;
    }
    
    if (empty($author)) {
        echo json_encode([
            'success' => false,
            'message' => 'Author is required.'
        ]);
        return;
    }
    
    // Format content if needed (convert newlines to paragraphs)
    if (strpos($content, '<p>') === false) {
        $content = formatContent($content);
    }
    
    try {
        // Get current news data for comparison
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $current_news = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$current_news) {
            echo json_encode([
                'success' => false,
                'message' => 'News article not found.'
            ]);
            return;
        }
        
        // Handle image upload
        $image = $current_news['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = __DIR__ . '/../../uploads/news/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            // Move uploaded file
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = 'uploads/news/' . $file_name;
                
                // Delete old image if exists
                if ($current_news['image'] && file_exists(__DIR__ . '/../../' . $current_news['image'])) {
                    unlink(__DIR__ . '/../../' . $current_news['image']);
                }
            }
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update news
        $sql = "UPDATE news SET
            title = :title,
            content = :content,
            author = :author,
            image = :image,
            status = :status,
            updated_by = :updated_by";
        
        // Add date_published to query if provided
        if ($date_published) {
            $sql .= ", date_published = :date_published";
        }
        
        $sql .= " WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $params = [
            'id' => $id,
            'title' => $title,
            'content' => $content,
            'author' => $author,
            'image' => $image,
            'status' => $status,
            'updated_by' => $_SESSION['user_id']
        ];
        
        // Add date_published to params if provided
        if ($date_published) {
            $params['date_published'] = $date_published;
        }
        
        $result = $stmt->execute($params);
        
        if ($result) {
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'update', 'news', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Updated news article: {$title}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Create or update notification if article is published
            if ($status === 'published') {
                try {
                    $notificationManager = new NotificationManager($pdo);
                    
                    // Check if notification already exists
                    $notification = $pdo->prepare(
                        "SELECT id FROM notifications WHERE entity_type = 'news' AND entity_id = :news_id"
                    );
                    $notification->execute(['news_id' => $id]);
                    $existing = $notification->fetch();
                    
                    if ($existing) {
                        // Update existing notification
                        $notificationManager->updateNewsNotification(
                            $existing['id'],
                            $title,
                            substr(strip_tags($content), 0, 150) . '...',
                            true,  // is_active
                            true,  // is_sticky
                            7      // daysActive
                        );
                        error_log("Updated notification for published article ID: $id");
                    } else {
                        // Create new notification
                        $notificationManager->createNewsNotification(
                            $title,
                            substr(strip_tags($content), 0, 150) . '...',
                            $id,
                            true,  // is_active
                            true,  // is_sticky
                            7      // daysActive
                        );
                        error_log("Created new notification for published article ID: $id");
                    }
                } catch (Exception $e) {
                    // Log any notification errors but don't fail the article update
                    error_log("Error handling notification for article $id: " . $e->getMessage());
                }
            } else if ($current_news['status'] === 'published' && $status !== 'published') {
                // If article was published and is being unpublished, deactivate the notification
                try {
                    $notificationManager = new NotificationManager($pdo);
                    $notificationManager->deactivateNotification('news', $id);
                    error_log("Deactivated notification for unpublished article ID: $id");
                } catch (Exception $e) {
                    error_log("Error deactivating notification for article $id: " . $e->getMessage());
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'News article updated successfully.'
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update news article.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Delete a news article
 */
function deleteNews() {
    global $pdo;
    
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'News ID is required.'
        ]);
        return;
    }
    
    try {
        // Get news data for logging
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $news = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$news) {
            echo json_encode([
                'success' => false,
                'message' => 'News article not found.'
            ]);
            return;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Delete news
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = :id");
        $result = $stmt->execute(['id' => $id]);
        
        if ($result) {
            // Delete associated notifications
            require_once __DIR__ . '/../../includes/NotificationManager.php';
            try {
                $notificationManager = new NotificationManager($pdo);
                
                // First, find all notifications that reference this news article
                $notifStmt = $pdo->prepare("SELECT id, title, news_id FROM news_notifications WHERE news_id = ?");
                $notifStmt->execute([$id]);
                $notifications = $notifStmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($notifications)) {
                    error_log("Found " . count($notifications) . " notifications to delete for news ID: $id");
                    
                    // Delete the notifications
                    $deletedCount = $notificationManager->deleteNotificationsByNewsId($id);
                    
                    // Verify deletion
                    $verifyStmt = $pdo->prepare("SELECT COUNT(*) FROM news_notifications WHERE news_id = ?");
                    $verifyStmt->execute([$id]);
                    $remaining = $verifyStmt->fetchColumn();
                    
                    if ($remaining > 0) {
                        error_log("Warning: Failed to delete all notifications for news ID $id. $remaining notifications remain.");
                    } else {
                        error_log("Successfully deleted $deletedCount notifications for news ID: $id");
                    }
                } else {
                    error_log("No notifications found for news ID: $id");
                }
                
            } catch (Exception $e) {
                error_log("Error deleting notifications for news ID $id: " . $e->getMessage());
                error_log("Error trace: " . $e->getTraceAsString());
                // Continue with news deletion even if notification deletion fails
            }
            
            // Delete news image if exists
            if ($news['image'] && file_exists(__DIR__ . '/../../' . $news['image'])) {
                unlink(__DIR__ . '/../../' . $news['image']);
            }
            
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'delete', 'news', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Deleted news article: {$news['title']}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'News article deleted successfully.'
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to delete news article.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Format content by converting newlines to paragraphs
 */
function formatContent($content) {
    // Remove existing HTML tags
    $content = strip_tags($content);
    
    // Split by double newlines (paragraphs)
    $paragraphs = preg_split('/\r\n\r\n|\n\n/', $content);
    
    // Wrap each paragraph in <p> tags
    $formatted = '';
    foreach ($paragraphs as $paragraph) {
        if (trim($paragraph) !== '') {
            $formatted .= '<p>' . nl2br(trim($paragraph)) . '</p>';
        }
    }
    
    return $formatted;
}
