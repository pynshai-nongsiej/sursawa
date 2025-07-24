<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db/config.php';

$response = [
    'success' => false,
    'notifications' => [],
    'hasNew' => false
];

try {
    // Get database connection using PDO
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    // Check if user has seen the latest notification (using session)
    $last_seen = isset($_SESSION['last_notification_check']) ? 
                 new DateTime($_SESSION['last_notification_check']) : 
                 new DateTime('2000-01-01');
    
    // Update last check time
    $_SESSION['last_notification_check'] = date('Y-m-d H:i:s');
    
    // Get active notifications
    $current_time = date('Y-m-d H:i:s');
    $query = "SELECT * FROM news_notifications 
              WHERE is_active = 1 
              AND (start_date IS NULL OR start_date <= :current_time) 
              AND (end_date IS NULL OR end_date >= :current_time2)
              ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':current_time', $current_time, PDO::PARAM_STR);
    $stmt->bindParam(':current_time2', $current_time, PDO::PARAM_STR);
    $stmt->execute();
    
    $notifications = [];
    $hasNew = false;
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $notifications[] = $row;
        // Check if this notification is new since last check
        $notification_time = new DateTime($row['created_at']);
        if ($notification_time > $last_seen) {
            $hasNew = true;
        }
    }
    
    $response['success'] = true;
    $response['notifications'] = $notifications;
    $response['hasNew'] = $hasNew;
    
} catch (PDOException $e) {
    $response['error'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    $response['error'] = 'Failed to fetch notifications: ' . $e->getMessage();
}

echo json_encode($response);
