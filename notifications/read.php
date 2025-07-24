<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/NotificationManager.php';

// Check if this is an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Set JSON content type for AJAX responses
if ($isAjax) {
    header('Content-Type: application/json');
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if ($isAjax) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in to view notifications']);
    } else {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
    }
    exit;
}

// Check if notification ID is provided and valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    if ($isAjax) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
    } else {
        $_SESSION['error'] = 'Invalid notification ID';
        header('Location: /notifications');
    }
    exit;
}

$notification_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

try {
    // Initialize NotificationManager
    $notificationManager = new NotificationManager($pdo);

    // Get notification details first to verify ownership
    $sql = "SELECT id, related_id, related_type, title, message, is_read, created_at 
            FROM notifications 
            WHERE id = :id AND user_id = :user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $notification_id,
        ':user_id' => $user_id
    ]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$notification) {
        throw new Exception('Notification not found or access denied');
    }

    // Mark notification as read if not already read
    if (!$notification['is_read']) {
        $notificationManager->markAsRead($notification_id, $user_id);
    }
    
    // Determine redirect URL based on notification type
    $redirect_url = "/notifications"; // Default fallback
    
    // Only redirect for specific notification types
    if (!empty($notification['related_type']) && !empty($notification['related_id'])) {
        switch ($notification['related_type']) {
            case 'news':
                $redirect_url = "/news/view.php?id=" . (int)$notification['related_id'];
                break;
            case 'chat_room':
                $redirect_url = "/chat/room.php?id=" . (int)$notification['related_id'];
                break;
            case 'message':
                $redirect_url = "/messages/view.php?id=" . (int)$notification['related_id'];
                break;
            case 'comment':
                $redirect_url = "/lyrics/view.php?id=" . (int)$notification['related_id'] . "#comments";
                break;
            case 'like':
                $redirect_url = "/lyrics/view.php?id=" . (int)$notification['related_id'];
                break;
        }
    }
    
    // For AJAX requests, return JSON response
    if ($isAjax) {
        echo json_encode([
            'success' => true,
            'redirect' => $redirect_url,
            'notification' => [
                'id' => $notification_id,
                'is_read' => true,
                'type' => $notification['related_type'],
                'title' => $notification['title'],
                'message' => $notification['message'],
                'created_at' => $notification['created_at']
            ]
        ]);
    } else {
        // For regular requests, redirect
        header("Location: $redirect_url");
    }
    exit;
    
} catch (PDOException $e) {
    // Log the error with more context
    error_log(sprintf(
        'Database error processing notification %d for user %d: %s',
        $notification_id ?? 0,
        $user_id,
        $e->getMessage()
    ));
    
    // Return appropriate error response
    if ($isAjax) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error processing notification'
        ]);
    } else {
        $_SESSION['error'] = 'An error occurred while processing your request';
        header('Location: /notifications');
    }
    exit;
    
} catch (Exception $e) {
    // Log the error
    error_log(sprintf(
        'Error processing notification %d for user %d: %s',
        $notification_id ?? 0,
        $user_id,
        $e->getMessage()
    ));
    
    // Return appropriate error response
    if ($isAjax) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    } else {
        $_SESSION['error'] = $e->getMessage();
        header('Location: /notifications');
    }
    exit;
}
