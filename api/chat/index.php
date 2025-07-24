<?php
header('Content-Type: application/json');
require_once '../../db/config.php';

// Get the request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

// Extract room ID from URL
$room_id = isset($path_parts[2]) ? intval($path_parts[2]) : 0;
$action = $path_parts[3] ?? '';

// Check if user is authenticated
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Route the request
switch ($method) {
    case 'GET':
        if ($action === 'members') {
            // Get room members
            try {
                // Get online members
                $stmt = $pdo->prepare("
                    SELECT 
                        u.id, 
                        COALESCE(u.full_name, u.username) as name,
                        CASE 
                            WHEN u.profile_image IS NOT NULL AND u.profile_image != '' 
                            THEN CONCAT('uploads/profiles/', u.profile_image)
                            ELSE 'assets/images/user-avatar.png'
                        END as avatar
                    FROM chat_room_members crm
                    JOIN users u ON crm.user_id = u.id
                    WHERE crm.room_id = ? AND crm.is_online = 1
                    ORDER BY crm.last_seen DESC
                ");
                $stmt->execute([$room_id]);
                $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get total members count
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM chat_room_members WHERE room_id = ? AND is_online = 1");
                $stmt->execute([$room_id]);
                $count = $stmt->fetch()['count'];
                
                echo json_encode([
                    'success' => true,
                    'count' => $count,
                    'members' => $members
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            }
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Not found']);
        }
        break;
        
    case 'POST':
        if ($action === 'presence') {
            // Update user's presence
            try {
                $stmt = $pdo->prepare("
                    UPDATE chat_room_members 
                    SET last_seen = NOW(), is_online = 1 
                    WHERE room_id = ? AND user_id = ?
                ");
                $stmt->execute([$room_id, $user_id]);
                
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update presence']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Not found']);
        }
        break;
        
    case 'DELETE':
        if ($action === 'leave') {
            // Handle user leaving the room
            try {
                $stmt = $pdo->prepare("
                    UPDATE chat_room_members 
                    SET is_online = 0 
                    WHERE room_id = ? AND user_id = ?
                ");
                $stmt->execute([$room_id, $user_id]);
                
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update status']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Not found']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        break;
}
