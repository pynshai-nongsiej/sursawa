<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../db/config.php';

$response = [
    'success' => false,
    'hasNew' => false,
    'latestNotification' => null
];

try {
    $since = $_GET['since'] ?? date('Y-m-d H:i:s', strtotime('-1 day'));
    
    // Get database connection using PDO
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    // Check for new notifications since the given time
    $query = "SELECT * FROM news_notifications 
              WHERE is_active = 1 
              AND (start_date IS NULL OR start_date <= NOW()) 
              AND (end_date IS NULL OR end_date >= NOW())
              AND created_at > :since
              ORDER BY created_at DESC
              LIMIT 1";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':since', $since, PDO::PARAM_STR);
    $stmt->execute();
    
    $latestNotification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($latestNotification) {
        $response['hasNew'] = true;
        $response['latestNotification'] = $latestNotification;
    }
    
    $response['success'] = true;
    
} catch (PDOException $e) {
    $response['error'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    $response['error'] = 'Failed to check for new notifications: ' . $e->getMessage();
}

echo json_encode($response);
