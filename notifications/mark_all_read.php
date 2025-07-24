<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/NotificationManager.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON content type for AJAX responses
if (is_ajax_request()) {
    header('Content-Type: application/json');
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if (is_ajax_request()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in to mark notifications as read']);
    } else {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
    }
    exit;
}

try {
    // Initialize NotificationManager
    $notificationManager = new NotificationManager($pdo);
    $user_id = (int)$_SESSION['user_id'];
    
    // Mark all notifications as read
    $success = $notificationManager->markAllAsRead($user_id);
    $unread_count = $notificationManager->getUnreadCount($user_id);
    
    if (is_ajax_request()) {
        echo json_encode([
            'success' => $success,
            'unread_count' => $unread_count,
            'message' => 'All notifications marked as read'
        ]);
    } else {
        // Handle redirect for non-AJAX requests
        $redirect = isset($_POST['redirect']) 
            ? filter_var($_POST['redirect'], FILTER_SANITIZE_URL) 
            : ($_SERVER['HTTP_REFERER'] ?? '/notifications');
            
        header("Location: " . $redirect);
    }
} catch (Exception $e) {
    error_log(sprintf(
        'Error marking notifications as read for user %d: %s',
        $_SESSION['user_id'] ?? 0,
        $e->getMessage()
    ));

    if (is_ajax_request()) {
        // Prepare error details
        $errorDetails = [
            'success' => false,
            'error' => 'Failed to mark notifications as read',
            'message' => $e->getMessage(),
            'code' => $e->getCode()
        ];
        
        // In production, only show generic error
        if (getenv('APP_ENV') !== 'development') {
            $errorDetails = [
                'success' => false,
                'message' => 'An error occurred while marking notifications as read'
            ];
        }
        
        http_response_code(500);
        echo json_encode($errorDetails);
    } else {
        $_SESSION['error'] = 'An error occurred while marking notifications as read';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/notifications'));
    }
    exit;
}
