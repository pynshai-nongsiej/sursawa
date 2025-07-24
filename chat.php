<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Start session at the very beginning
session_start();

// Set page title
$page_title = "Chat Rooms | Sursawa Khasi";

// Include database configuration
require_once 'db/config.php';

// Include moderation functions
require_once 'includes/chat-moderation.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// If not logged in, redirect to login page with chat as the redirect target
if (!$is_logged_in && !isset($_GET['preview'])) {
    header('Location: login.php?redirect=chat');
    exit;
}

// Initialize variables
$chat_rooms = [];
$is_banned = false;
$ban_reason = '';
$ban_expiry = null;
$is_premium_user = false;

// Check if user is banned (using moderation helper function)
if ($is_logged_in) {
    $ban_info = checkUserBan($pdo, $_SESSION['user_id']);
    $is_banned = $ban_info['is_banned'];
    $ban_reason = $ban_info['reason'];
    $ban_expiry = $ban_info['expires_at'];
    
    // Check premium status
    $is_premium_user = checkPremiumStatus($pdo, $_SESSION['user_id']);
}

// Fetch chat rooms from database (simplified)
try {
    $stmt = $pdo->query("SELECT * FROM chat_rooms WHERE is_active = 1 ORDER BY name");
    $chat_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error but continue with empty array
    error_log('Error fetching chat rooms: ' . $e->getMessage());
}

// Get notification counts if available
$notifications = [];
if ($is_logged_in) {
    try {
        // Check if notification table exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'chat_notifications'");
        $stmt->execute();
        $notifications_table_exists = (bool)$stmt->fetchColumn();
        
        if ($notifications_table_exists) {
            // Get unread notifications for each room
            $stmt = $pdo->prepare("SELECT room_id, COUNT(*) as count FROM chat_notifications WHERE user_id = ? AND is_read = 0 GROUP BY room_id");
            $stmt->execute([$_SESSION['user_id']]);
            $notification_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($notification_data as $notification) {
                $notifications[$notification['room_id']] = $notification['count'];
            }
        }
    } catch (PDOException $e) {
        // Log error but continue with empty array
        error_log('Error fetching notifications: ' . $e->getMessage());
    }
}

// Function to get notification count for a room
function getNotificationCount($room_id, $notifications) {
    return isset($notifications[$room_id]) ? $notifications[$room_id] : 0;
}

// Include header
include 'components/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Chat Rooms - Sursawa Khasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Noto Sans', sans-serif;
            background-color: #f0f4f8;
            color: #333;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            flex: 1;
        }
        
        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            position: relative;
        }
        
        .glassmorphism:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(31, 38, 135, 0.15);
        }
        
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .room-card {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .room-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .room-icon {
            width: 50px;
            height: 50px;
            background-color: #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 24px;
            color: #4a5568;
        }
        
        .room-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            color: #2d3748;
        }
        
        .room-type {
            font-size: 14px;
            color: #718096;
            margin-top: 2px;
        }
        
        .room-description {
            color: #4a5568;
            margin-bottom: 20px;
            flex-grow: 1;
        }
        
        .room-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }
        
        .room-stats {
            display: flex;
            align-items: center;
            color: #718096;
            font-size: 14px;
        }
        
        .room-stats i {
            margin-right: 5px;
        }
        
        .room-stats span {
            margin-right: 10px;
        }
        
        .btn-primary {
            background-color: #4EC9D3;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #3BB4C1;
        }
        
        .btn-secondary {
            background-color: #F9A826;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .btn-secondary:hover {
            background-color: #E59819;
        }
        
        .premium-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #F9A826;
            color: white;
            font-size: 12px;
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 20px;
        }
        
        .notification-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #EF4444;
            color: white;
            font-size: 12px;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 20px;
            min-width: 20px;
            text-align: center;
        }
        
        .ban-notification {
            background-color: #FEF2F2;
            border-left: 4px solid #EF4444;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .ban-title {
            color: #B91C1C;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-icon {
            font-size: 48px;
            color: #CBD5E0;
            margin-bottom: 20px;
        }
        
        .chat-preview {
            margin-top: 40px;
            padding: 20px;
        }
        
        .chat-messages {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 20px;
        }
        
        .message {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
        }
        
        .message-received {
            background-color: #E2E8F0;
            color: #2D3748;
            border-radius: 18px 18px 18px 0;
        }
        
        .message-sent {
            margin-left: auto;
            background-color: #4EC9D3;
            color: white;
            border-radius: 18px 18px 0 18px;
        }
        
        .message-info {
            font-size: 12px;
            margin-top: 5px;
            color: #718096;
        }
        
        .message-sent .message-info {
            color: rgba(255, 255, 255, 0.8);
            text-align: right;
        }
        
        @media (max-width: 768px) {
            .room-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100">
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-center mb-2 text-gray-800 animate-fade-in">Chat Rooms</h1>
        <p class="text-center text-gray-600 mb-8 animate-fade-in">Connect with other Khasi music fans in real-time</p>
        
        <?php if ($is_banned): ?>
        <!-- Ban notification -->
        <div class="glassmorphism p-6 mb-8 border-l-4 border-red-500 animate-fade-in">
            <h3 class="text-xl font-bold mb-2 text-red-600">Account Restricted</h3>
            <p class="text-gray-700 mb-2">Your access to the chat system has been restricted.</p>
            <p class="text-gray-600 mb-1"><strong>Reason:</strong> <?php echo htmlspecialchars($ban_reason); ?></p>
            <?php if ($ban_expiry): ?>
            <p class="text-gray-600"><strong>Restriction ends:</strong> <?php echo date('F j, Y, g:i a', strtotime($ban_expiry)); ?></p>
            <?php else: ?>
            <p class="text-gray-600"><strong>Restriction type:</strong> Permanent</p>
            <?php endif; ?>
            <p class="mt-4 text-sm text-gray-500">If you believe this is an error, please contact the site administrators.</p>
        </div>
        <?php endif; ?>
        
        <?php if (!$is_banned && empty($chat_rooms)): ?>
            <div class="glassmorphism p-8 text-center animate-fade-in">
                <div class="text-6xl mb-4 text-gray-400">💬</div>
                <h3 class="text-xl font-bold mb-2 text-gray-700">No Chat Rooms Available</h3>
                <p class="text-gray-600 mb-6">There are currently no chat rooms available. Please check back later or contact an administrator.</p>
            </div>
        <?php elseif (!$is_banned): ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 stagger-animation">
                <?php foreach ($chat_rooms as $room): ?>
                <div class="glassmorphism relative animate-fade-in">
                    <?php if (isset($room['premium_only']) && $room['premium_only'] && !$is_premium_user): ?>
                    <div class="absolute top-0 right-0 bg-yellow-400 text-xs font-bold px-3 py-1 rounded-bl-lg rounded-tr-lg text-gray-800">
                        Premium Only
                    </div>
                    <?php endif; ?>
                    
                    <?php 
                    $notification_count = isset($room['id']) ? getNotificationCount($room['id'], $notifications) : 0;
                    if ($notification_count > 0): 
                    ?>
                    <span class="notification-badge"><?php echo $notification_count; ?>+</span>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-gray-200 rounded-full mr-4 flex items-center justify-center overflow-hidden">
                                <span class="text-2xl">💬</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-800"><?php echo isset($room['name']) ? htmlspecialchars($room['name']) : 'Chat Room'; ?></h3>
                                <p class="text-sm text-gray-600"><?php echo (isset($room['premium_only']) && $room['premium_only']) ? 'Premium' : 'General'; ?> Room</p>
                            </div>
                        </div>
                        
                        <?php if (!empty($room['description'])): ?>
                        <p class="text-gray-700 mb-4"><?php echo htmlspecialchars($room['description']); ?></p>
                        <?php else: ?>
                        <p class="text-gray-700 mb-4">Join this room to chat with other members.</p>
                        <?php endif; ?>
                        
                        <div class="mt-4 flex justify-end">
                            <?php if (isset($room['premium_only']) && $room['premium_only'] && !$is_premium_user): ?>
                            <a href="premium.php?redirect=<?php echo urlencode('chat-room.php?id=' . $room['id']); ?>" class="btn-secondary">
                                Upgrade to Premium
                            </a>
                            <?php else: ?>
                            <a href="chat-room.php<?php echo isset($room['id']) ? '?id=' . urlencode($room['id']) : ''; ?>" class="btn-primary">
                                Join Room
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Chat Preview -->
        <div class="glassmorphism p-6 mt-12 animate-float">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">Chat Preview</h2>
            <p class="text-gray-600 mb-6">See what's happening in our chat rooms. Join a room to start chatting!</p>
            
            <div class="chat-messages">
                <div class="message message-received">
                    <div class="message-content">Hi everyone! I'm looking for recommendations on new Khasi songs.</div>
                    <div class="message-info">John Doe • 5 minutes ago</div>
                </div>
                
                <div class="message message-sent">
                    <div class="message-content">I'd recommend checking out the latest album by Lamphrang Diengdoh!</div>
                    <div class="message-info">You • 3 minutes ago</div>
                </div>
                
                <div class="message message-received">
                    <div class="message-content">Thanks for the suggestion! I'll check it out right away.</div>
                    <div class="message-info">John Doe • 2 minutes ago</div>
                </div>
                
                <div class="message message-received">
                    <div class="message-content">Has anyone heard the new single by Banrilang Jyrwa? It's amazing!</div>
                    <div class="message-info">Jane Smith • Just now</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include footer with glassmorphism theme -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Animation for staggered elements
        document.addEventListener('DOMContentLoaded', function() {
            const staggerItems = document.querySelectorAll('.stagger-animation > *');
            staggerItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
