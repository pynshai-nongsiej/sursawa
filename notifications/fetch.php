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
        'notifications' => []
    ]);
    exit;
}

try {
    // Initialize NotificationManager
    $notificationManager = new NotificationManager($pdo);
    $user_id = (int)$_SESSION['user_id'];
    
    // Get limit from query parameter or use default
    $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 10) : 5;
    
    // Get unread only flag
    $unread_only = isset($_GET['unread']) && $_GET['unread'] === 'true';
    
    // Get notifications
    $notifications = $notificationManager->getUserNotifications($user_id, $limit, $unread_only);
    
    // Format notifications for response
    $formatted_notifications = [];
    foreach ($notifications as $notification) {
        $formatted_notifications[] = [
            'id' => (int)$notification['id'],
            'title' => htmlspecialchars($notification['title']),
            'message' => htmlspecialchars($notification['message']),
            'type' => $notification['type'],
            'is_read' => (bool)$notification['is_read'],
            'created_at' => $notification['created_at'],
            'time_ago' => get_time_ago($notification['created_at']),
            'url' => "/notifications/read/{$notification['id']}",
            'icon' => get_notification_icon($notification['type']),
            'icon_bg' => get_notification_icon_bg($notification['type'])
        ];
    }
    
    // Get unread count for the badge
    $unread_count = $notificationManager->getUnreadCount($user_id);
    
    // Return the response
    echo json_encode([
        'success' => true,
        'notifications' => $formatted_notifications,
        'unread_count' => $unread_count,
        'has_more' => count($notifications) >= $limit,
        'total_unread' => $unread_count,
        'timestamp' => time()
    ]);
    
} catch (PDOException $e) {
    // Database error
    error_log(sprintf(
        'Database error fetching notifications for user %d: %s',
        $_SESSION['user_id'] ?? 0,
        $e->getMessage()
    ));
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch notifications',
        'notifications' => [],
        'unread_count' => 0
    ]);
    
} catch (Exception $e) {
    // Log the error with context
    error_log(sprintf(
        'Error fetching notifications for user %d: %s',
        $_SESSION['user_id'] ?? 0,
        $e->getMessage()
    ));
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching notifications',
        'notifications' => [],
        'unread_count' => 0,
        'debug' => (getenv('APP_ENV') === 'development') ? $e->getMessage() : null
    ]);
}

/**
 * Helper function to format time as "time ago"
 */
function get_time_ago($time) {
    $time_difference = time() - strtotime($time);
    
    if ($time_difference < 1) { return 'just now'; }
    
    $condition = [
        12 * 30 * 24 * 60 * 60  =>  'year',
        30 * 24 * 60 * 60       =>  'month',
        24 * 60 * 60            =>  'day',
        60 * 60                 =>  'hour',
        60                      =>  'minute',
        1                       =>  'second'
    ];
    
    foreach ($condition as $secs => $str) {
        $d = $time_difference / $secs;
        if ($d >= 1) {
            $t = round($d);
            return $t . ' ' . $str . ($t > 1 ? 's' : '') . ' ago';
        }
    }
}

/**
 * Helper function to get icon class for notification type
 */
function get_notification_icon($type) {
    $icons = [
        'message' => 'chat',
        'comment' => 'comment',
        'like' => 'favorite',
        'follow' => 'person_add',
        'mention' => 'alternate_email',
        'system' => 'notifications',
        'warning' => 'warning',
        'success' => 'check_circle',
        'error' => 'error',
        'info' => 'info'
    ];
    
    return $icons[$type] ?? 'notifications';
}

/**
 * Helper function to get background color class for notification icon
 */
function get_notification_icon_bg($type) {
    $bg_classes = [
        'message' => 'bg-blue-100 text-blue-600',
        'comment' => 'bg-green-100 text-green-600',
        'like' => 'bg-red-100 text-red-600',
        'follow' => 'bg-purple-100 text-purple-600',
        'mention' => 'bg-indigo-100 text-indigo-600',
        'system' => 'bg-gray-100 text-gray-600',
        'warning' => 'bg-yellow-100 text-yellow-600',
        'success' => 'bg-teal-100 text-teal-600',
        'error' => 'bg-red-100 text-red-600',
        'info' => 'bg-blue-100 text-blue-600'
    ];
    
    return $bg_classes[$type] ?? 'bg-gray-100 text-gray-600';
}

exit;
