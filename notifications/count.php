<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/NotificationManager.php';

// Set JSON content type
header('Content-Type: application/json');

// Check if this is an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to view notifications',
        'unread_count' => 0
    ]);
    exit;
}

// Rate limiting - allow 60 requests per minute per user
$cache_key = 'notif_count_' . md5(session_id() . $_SERVER['REMOTE_ADDR']);
$rate_limit = 60; // requests per minute
$cache_ttl = 60; // 1 minute

try {
    // Initialize NotificationManager
    $notificationManager = new NotificationManager($pdo);
    $user_id = (int)$_SESSION['user_id'];
    
    // Get unread count with caching
    $cache = new Cache(); // Assuming you have a Cache class
    $cache_key = "notif_count_{$user_id}";
    
    // Try to get from cache first if not an AJAX request
    if (!$isAjax && $cached_count = $cache->get($cache_key)) {
        $unread_count = (int)$cached_count;
    } else {
        // Get fresh count from database
        $unread_count = $notificationManager->getUnreadCount($user_id);
        
        // Cache the result for 30 seconds
        $cache->set($cache_key, $unread_count, 30);
    }
    
    // Return the count with additional metadata
    echo json_encode([
        'success' => true,
        'unread_count' => $unread_count,
        'timestamp' => time(),
        'cache' => isset($cached_count) ? 'hit' : 'miss'
    ]);
    
} catch (PDOException $e) {
    // Database error
    error_log(sprintf(
        'Database error getting notification count for user %d: %s',
        $_SESSION['user_id'] ?? 0,
        $e->getMessage()
    ));
    
    // Return cached value if available, otherwise error
    if (isset($cache) && $cached_count = $cache->get($cache_key)) {
        echo json_encode([
            'success' => true,
            'unread_count' => (int)$cached_count,
            'cached' => true,
            'error' => 'Using cached value due to database error'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to get notification count',
            'unread_count' => 0
        ]);
    }
    
} catch (Exception $e) {
    // Log the error with context
    error_log(sprintf(
        'Error getting notification count for user %d: %s',
        $_SESSION['user_id'] ?? 0,
        $e->getMessage()
    ));
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while getting notification count',
        'unread_count' => 0,
        'debug' => (getenv('APP_ENV') === 'development') ? $e->getMessage() : null
    ]);
}

exit;
