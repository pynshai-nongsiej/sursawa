<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Include chat moderation helper functions
require_once 'includes/chat-moderation.php';

// Get room ID from URL parameter
$room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Check if user is banned from the room or globally
$ban_info = checkUserBan($pdo, $_SESSION['user_id'], $room_id);
if ($ban_info['is_banned']) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'You are banned from this chat room']);
    exit;
}

// Check if user is a member of this room
try {
    $stmt = $pdo->prepare("SELECT role FROM artist_user_room_memberships WHERE user_id = ? AND room_id = ?");
    $stmt->execute([$_SESSION['user_id'], $room_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$membership) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'You are not a member of this chat room']);
        exit;
    }
    
    // Get room details
    $stmt = $pdo->prepare("SELECT * FROM artist_chat_rooms WHERE id = ? AND is_active = 1");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$room) {
        header('Content-Type: application/json');
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Chat room not found or inactive']);
        exit;
    }
    
    // Get latest messages for this room (limit to 50 most recent)
    $stmt = $pdo->prepare("
        SELECT 
            m.*, 
            COALESCE(u.full_name, u.username) as user_name,
            u.id as user_id
        FROM artist_chat_messages m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.room_id = ? 
        ORDER BY m.created_at DESC 
        LIMIT 50
    ");
    $stmt->execute([$room_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Reverse messages to show oldest first
    $messages = array_reverse($messages);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// Function to format timestamp
function formatTimestamp($timestamp) {
    $date = new DateTime($timestamp);
    $now = new DateTime();
    $diff = $now->getTimestamp() - $date->getTimestamp();
    
    if ($diff < 60) {
        return "Just now";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . " minute" . ($minutes > 1 ? "s" : "") . " ago";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
    } else {
        return $date->format('M j, g:i a');
    }
}

// Only output HTML if not an AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    header('Content-Type: text/html; charset=utf-8');
} else {
    // For AJAX requests, we might want to set different headers
    header('Content-Type: text/html; charset=utf-8');
}
?>

<?php if (empty($messages)): ?>
<div class="text-center text-gray-500 my-10">
    <div class="text-5xl mb-3">💬</div>
    <p>No messages yet. Be the first to send a message!</p>
</div>
<?php else: ?>
    <?php foreach ($messages as $message): ?>
        <?php 
        $is_own_message = $message['user_id'] == $_SESSION['user_id'];
        $is_anonymous = isset($room['type']) && $room['type'] === 'anonymous';
        $is_system_message = $message['user_id'] === null;
        
        if ($is_system_message) {
            $bubble_class = 'system';
        } elseif ($is_own_message && !$is_anonymous) {
            $bubble_class = 'sent';
        } else {
            $bubble_class = 'received';
        }
        ?>
        
        <div class="message">
            <div class="message-bubble <?php echo $bubble_class; ?> <?php echo $is_own_message ? 'own' : ''; ?>" data-message-id="<?php echo $message['id']; ?>" <?php if ($is_own_message && !$is_system_message && !$is_anonymous): ?>data-is-own="true"<?php endif; ?>>
                <div class="message-text"><?php echo htmlspecialchars($message['message']); ?></div>
            </div>
            <div class="message-info <?php echo $is_own_message ? 'sent' : ''; ?>">
                <?php if ($is_system_message): ?>
                    System Message • <?php echo formatTimestamp($message['created_at']); ?>
                <?php elseif ($is_anonymous): ?>
                    Anonymous • <?php echo formatTimestamp($message['created_at']); ?>
                <?php else: ?>
                    <?php echo $is_own_message ? 'You' : htmlspecialchars($message['user_name']); ?> • 
                    <?php echo formatTimestamp($message['created_at']); ?>
                    
                    <?php if (!$is_own_message): ?>
                    <span class="flag-message-btn" data-message-id="<?php echo $message['id']; ?>" title="Report this message">
                        🚩
                    </span>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if (isset($message['updated_at']) && $message['updated_at'] !== null): ?>
                <span class="text-xs italic ml-1">(edited)</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>