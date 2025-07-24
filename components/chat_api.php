<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for CORS and JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database configuration
require_once 'db/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get request method and content type
$method = $_SERVER['REQUEST_METHOD'];
$content_type = $_SERVER['CONTENT_TYPE'] ?? '';

// Get request data
$input = [];
if (strpos($content_type, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

// Get URL path segments
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));
$endpoint = $path_parts[1] ?? ''; // 'chat_api.php'
$action = $path_parts[2] ?? '';
$param1 = $path_parts[3] ?? '';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

// Authentication check
function is_authenticated() {
    return isset($_SESSION['user_id']);
}

// Require authentication
function require_auth() {
    if (!is_authenticated()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }
    return $_SESSION['user_id'];
}

// Get user's premium status
function is_premium_user($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user && $user['is_premium'] == 1;
}

// Check if user is banned from chat
function is_user_banned($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM user_bans WHERE user_id = ? AND (expires_at > NOW() OR expires_at IS NULL)");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Main API router
try {
    // Check for database connection
    if (!isset($pdo)) {
        throw new Exception('Database connection failed');
    }

    // Handle different endpoints
    switch ("$method:$action") {
        // Get chat room messages
        case 'GET:messages':
            $room_id = intval($_GET['room_id'] ?? 0);
            $limit = min(intval($_GET['limit'] ?? 50), 100);
            $before_id = intval($_GET['before_id'] ?? 0);
            
            $user_id = require_auth();
            
            // Check if user has access to the room
            $stmt = $pdo->prepare("SELECT 1 FROM chat_room_members WHERE room_id = ? AND user_id = ?");
            $stmt->execute([$room_id, $user_id]);
            if (!$stmt->fetch()) {
                throw new Exception('Access denied to this room');
            }
            
            // Build query
            $query = "SELECT 
                        m.id, m.user_id, u.username, u.profile_image,
                        CONCAT('uploads/profiles/', u.profile_image) as avatar,
                        m.message, m.created_at, m.updated_at,
                        (SELECT COUNT(*) FROM message_reactions mr WHERE mr.message_id = m.id) as reaction_count,
                        (SELECT GROUP_CONCAT(CONCAT(mr.emoji, ':', COUNT(*)) SEPARATOR ',')
                         FROM message_reactions mr 
                         WHERE mr.message_id = m.id 
                         GROUP BY mr.emoji) as reactions
                      FROM chat_messages m
                      JOIN users u ON m.user_id = u.id
                      WHERE m.room_id = ?";
            
            $params = [$room_id];
            
            if ($before_id > 0) {
                $query .= " AND m.id < ?";
                $params[] = $before_id;
            }
            
            $query .= " ORDER BY m.created_at DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Process reactions
            foreach ($messages as &$msg) {
                $msg['reactions'] = [];
                if (!empty($msg['reaction_count'])) {
                    $reactions = [];
                    $pairs = explode(',', $msg['reaction_count']);
                    foreach ($pairs as $pair) {
                        list($emoji, $count) = explode(':', $pair);
                        $reactions[] = [
                            'emoji' => $emoji,
                            'count' => (int)$count
                        ];
                    }
                    $msg['reactions'] = $reactions;
                }
                unset($msg['reaction_count']);
            }
            
            $response = [
                'success' => true,
                'data' => array_reverse($messages) // Return in chronological order
            ];
            break;
            
        // Send a new message
        case 'POST:messages':
            $user_id = require_auth();
            
            // Validate input
            $room_id = intval($input['room_id'] ?? 0);
            $message = trim($input['message'] ?? '');
            $parent_id = intval($input['parent_id'] ?? 0);
            
            if ($room_id <= 0) {
                throw new Exception('Invalid room ID');
            }
            
            if (empty($message)) {
                throw new Exception('Message cannot be empty');
            }
            
            // Check if user has access to the room
            $stmt = $pdo->prepare("SELECT is_premium FROM chat_rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$room) {
                throw new Exception('Room not found');
            }
            
            // Check if room is premium and user has access
            if ($room['is_premium'] && !is_premium_user($user_id, $pdo)) {
                throw new Exception('Premium subscription required for this room');
            }
            
            // Check if user is banned
            if (is_user_banned($user_id, $pdo)) {
                throw new Exception('You are banned from sending messages');
            }
            
            // Insert message
            $pdo->beginTransaction();
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO chat_messages (room_id, user_id, message, parent_id, created_at, updated_at)
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$room_id, $user_id, $message, $parent_id > 0 ? $parent_id : null]);
                $message_id = $pdo->lastInsertId();
                
                // Update room's last activity
                $stmt = $pdo->prepare("UPDATE chat_rooms SET last_activity = NOW() WHERE id = ?");
                $stmt->execute([$room_id]);
                
                // Get the full message with user details
                $stmt = $pdo->prepare("
                    SELECT m.*, u.username, u.profile_image,
                           CONCAT('uploads/profiles/', u.profile_image) as avatar
                    FROM chat_messages m
                    JOIN users u ON m.user_id = u.id
                    WHERE m.id = ?
                ");
                $stmt->execute([$message_id]);
                $new_message = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $new_message['reactions'] = [];
                
                $pdo->commit();
                
                $response = [
                    'success' => true,
                    'message' => 'Message sent',
                    'data' => $new_message
                ];
                
                // TODO: Trigger WebSocket event for real-time updates
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        // Toggle reaction on a message
        case 'POST:reactions':
            $user_id = require_auth();
            
            $message_id = intval($input['message_id'] ?? 0);
            $emoji = trim($input['emoji'] ?? '');
            
            if ($message_id <= 0) {
                throw new Exception('Invalid message ID');
            }
            
            if (empty($emoji)) {
                throw new Exception('Emoji is required');
            }
            
            // Check if user has access to the message's room
            $stmt = $pdo->prepare("
                SELECT 1 
                FROM chat_messages m
                JOIN chat_room_members crm ON m.room_id = crm.room_id
                WHERE m.id = ? AND crm.user_id = ?
            ");
            $stmt->execute([$message_id, $user_id]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Access denied');
            }
            
            // Check if reaction already exists
            $stmt = $pdo->prepare("
                SELECT id FROM message_reactions 
                WHERE message_id = ? AND user_id = ? AND emoji = ?
            ");
            $stmt->execute([$message_id, $user_id, $emoji]);
            
            if ($stmt->fetch()) {
                // Remove reaction
                $stmt = $pdo->prepare("
                    DELETE FROM message_reactions 
                    WHERE message_id = ? AND user_id = ? AND emoji = ?
                ");
                $stmt->execute([$message_id, $user_id, $emoji]);
                $action = 'removed';
            } else {
                // Add reaction
                $stmt = $pdo->prepare("
                    INSERT INTO message_reactions (message_id, user_id, emoji, created_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$message_id, $user_id, $emoji]);
                $action = 'added';
            }
            
            // Get updated reaction counts
            $stmt = $pdo->prepare("
                SELECT emoji, COUNT(*) as count 
                FROM message_reactions 
                WHERE message_id = ?
                GROUP BY emoji
            ");
            $stmt->execute([$message_id]);
            $reactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = [
                'success' => true,
                'message' => "Reaction $action",
                'data' => [
                    'message_id' => $message_id,
                    'reactions' => $reactions
                ]
            ];
            
            // TODO: Trigger WebSocket event for real-time updates
            break;
            
        // Get online users in a room
        case 'GET:members':
            $room_id = intval($_GET['room_id'] ?? 0);
            $user_id = require_auth();
            
            // Check if user has access to the room
            $stmt = $pdo->prepare("SELECT 1 FROM chat_room_members WHERE room_id = ? AND user_id = ?");
            $stmt->execute([$room_id, $user_id]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Access denied to this room');
            }
            
            // Get online members
            $stmt = $pdo->prepare("
                SELECT 
                    u.id, 
                    COALESCE(u.full_name, u.username) as name,
                    CASE 
                        WHEN u.profile_image IS NOT NULL AND u.profile_image != '' 
                        THEN CONCAT('uploads/profiles/', u.profile_image)
                        ELSE 'assets/images/user-avatar.png'
                    END as avatar,
                    crm.last_seen,
                    crm.is_online
                FROM chat_room_members crm
                JOIN users u ON crm.user_id = u.id
                WHERE crm.room_id = ?
                ORDER BY crm.is_online DESC, crm.last_seen DESC
            ");
            $stmt->execute([$room_id]);
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = [
                'success' => true,
                'data' => [
                    'count' => count($members),
                    'members' => $members
                ]
            ];
            break;
            
        // Update user presence
        case 'POST:presence':
            $user_id = require_auth();
            $room_id = intval($input['room_id'] ?? 0);
            
            if ($room_id <= 0) {
                throw new Exception('Invalid room ID');
            }
            
            // Update last seen and online status
            $stmt = $pdo->prepare("
                INSERT INTO chat_room_members (room_id, user_id, last_seen, is_online)
                VALUES (?, ?, NOW(), 1)
                ON DUPLICATE KEY UPDATE last_seen = NOW(), is_online = 1
            ");
            $stmt->execute([$room_id, $user_id]);
            
            $response = [
                'success' => true,
                'message' => 'Presence updated'
            ];
            break;
            
        // Default case for unsupported endpoints
        default:
            http_response_code(404);
            $response = [
                'success' => false,
                'message' => 'Endpoint not found'
            ];
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ];
    
    // Log the full error for debugging
    error_log('Database Error: ' . $e->getMessage());
    error_log('Stack Trace: ' . $e->getTraceAsString());
    
} catch (Exception $e) {
    http_response_code(400);
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
