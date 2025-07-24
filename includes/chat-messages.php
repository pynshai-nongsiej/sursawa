<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Get room ID from URL parameter
$room_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get latest messages for this room (limit to 50 most recent)
try {
    $stmt = $pdo->prepare("
        SELECT 
            m.*, 
            COALESCE(u.full_name, u.username) as user_name,
            u.id as user_id
        FROM chat_messages m 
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
    $messages = [];
    $error = "Error loading messages: " . $e->getMessage();
}
?>

<div class="message-list" id="messageList">
    <?php if (empty($messages)): ?>
    <div class="text-center text-gray-500 my-10">
        <div class="text-5xl mb-3">💬</div>
        <p>No messages yet. Be the first to send a message!</p>
    </div>
    <?php else: ?>
        <?php foreach ($messages as $message): ?>
            <?php 
            $is_own_message = $message['user_id'] == $_SESSION['user_id'];
            $is_anonymous = $room['type'] === 'anonymous';
            $is_system_message = $message['user_id'] === null && !$is_anonymous;
            
            if ($is_system_message) {
                $bubble_class = 'system';
            } elseif ($is_own_message && !$is_anonymous) {
                $bubble_class = 'sent';
            } else {
                $bubble_class = 'received';
            }
            ?>
            
            <div class="message-container animate-fade-in">
                <?php if ($bubble_class === 'received' && !$is_anonymous): ?>
                <div class="text-xs text-gray-500 mb-1 ml-2">
                    <?php echo htmlspecialchars($message['user_name'] ?? 'Unknown User'); ?>
                </div>
                <?php endif; ?>
                
                <div class="message-bubble <?php echo $bubble_class; ?> relative group">
                    <?php if (!$is_own_message && !$is_system_message): ?>
                    <div class="absolute right-0 top-0 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button type="button" class="flag-message-btn text-gray-400 hover:text-red-500" data-message-id="<?php echo $message['id']; ?>" title="Report this message">
                            <i class="material-icons" style="font-size: 16px;">flag</i>
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    <div class="text-xs <?php echo $bubble_class === 'sent' ? 'text-white/70' : 'text-gray-500'; ?> text-right mt-1">
                        <?php echo formatTimestamp($message['created_at']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
