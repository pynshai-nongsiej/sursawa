<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Include chat moderation helper functions
require_once 'includes/chat-moderation.php';

// Get room ID from URL parameter
$room_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_ajax = isset($_GET['ajax']);

// Handle AJAX message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && !isset($_GET['action'])) {
    $message = trim($_POST['message']);
    
    if (empty($message)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
        exit;
    }
    
    try {
        // Filter message for banned words
        $filtered = filterBannedWords($pdo, $message);
        
        // Insert message
        $stmt = $pdo->prepare("
            INSERT INTO artist_chat_messages (room_id, user_id, message, is_filtered, original_message, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $room_id,
            $_SESSION['user_id'],
            $filtered['filtered_message'],
            $filtered['is_filtered'] ? 1 : 0,
            $filtered['is_filtered'] ? $message : null
        ]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle room join/request/flag actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    // Handle message editing
    if ($action === 'edit_message') {
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'You must be logged in to edit messages']);
            exit;
        }
        
        $message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
        $new_message = isset($_POST['new_message']) ? trim($_POST['new_message']) : '';
        
        if (!$message_id || empty($new_message)) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid message ID or empty message']);
            exit;
        }
        
        try {
            // First check if the message belongs to the user
            $stmt = $pdo->prepare("SELECT user_id FROM artist_chat_messages WHERE id = ?");
            $stmt->execute([$message_id]);
            $message_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$message_data || $message_data['user_id'] != $_SESSION['user_id']) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'You can only edit your own messages']);
                exit;
            }
            
            // Filter the new message for banned words
            $filtered = filterBannedWords($pdo, $new_message);
            
            // Update the message
            $stmt = $pdo->prepare("
                UPDATE artist_chat_messages
                SET message = ?, is_filtered = ?, original_message = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            
            $result = $stmt->execute([
                $filtered['filtered_message'],
                $filtered['is_filtered'] ? 1 : 0,
                $filtered['is_filtered'] ? $new_message : null,
                $message_id,
                $_SESSION['user_id']
            ]);
            
            if ($result) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update message']);
            }
            exit;
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
    
    // Handle message deletion
    if ($action === 'delete_message') {
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'You must be logged in to delete messages']);
            exit;
        }
        
        $message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
        
        if (!$message_id) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
            exit;
        }
        
        try {
            // First check if the message belongs to the user
            $stmt = $pdo->prepare("SELECT user_id FROM artist_chat_messages WHERE id = ?");
            $stmt->execute([$message_id]);
            $message_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$message_data || $message_data['user_id'] != $_SESSION['user_id']) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'You can only delete your own messages']);
                exit;
            }
            
            // Delete the message
            $stmt = $pdo->prepare("DELETE FROM artist_chat_messages WHERE id = ? AND user_id = ?");
            $result = $stmt->execute([$message_id, $_SESSION['user_id']]);
            
            if ($result) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to delete message']);
            }
            exit;
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
    
    // Handle leaving the room
    if ($action === 'leave') {
        if (!isset($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
        
        try {
            // Delete the membership record
            $stmt = $pdo->prepare("DELETE FROM artist_user_room_memberships WHERE user_id = ? AND room_id = ?");
            $stmt->execute([$_SESSION['user_id'], $room_id]);
            
            // Redirect to the chat rooms list
            header('Location: artist-chat.php?message=' . urlencode('You have left the room successfully'));
            exit;
        } catch (PDOException $e) {
            // Redirect with error
            header('Location: artist-chat.php?error=' . urlencode('Failed to leave the room: ' . $e->getMessage()));
            exit;
        }
    }
    
    // Handle message flagging
    if ($action === 'flag_message' && $is_ajax) {
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'You must be logged in to report messages']);
            exit;
        }
        
        $message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : 'Reported by user';
        
        if (!$message_id) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
            exit;
        }
        
        try {
            // Flag the message using our helper function
            $flag_result = flagMessage($pdo, $message_id, $_SESSION['user_id'], $reason);
            
            if ($flag_result) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Message reported successfully']);
            } else {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to report message']);
            }
            exit;
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'An error occurred', 'debug' => $e->getMessage()]);
            exit;
        }
    }
    
    // Handle room join request
    if ($action === 'join' && isset($_POST['join'])) {
        // Handle direct join for open rooms
        try {
            // Insert membership record
            $stmt = $pdo->prepare("INSERT INTO artist_user_room_memberships (user_id, room_id, role, joined_at) VALUES (?, ?, 'member', NOW())");
            $stmt->execute([$_SESSION['user_id'], $room_id]);
            
            // Redirect back to the room
            header('Location: artist-chat-room.php?id=' . $room_id);
            exit;
        } catch (PDOException $e) {
            // Likely a duplicate entry, just redirect back
            header('Location: artist-chat-room.php?id=' . $room_id);
            exit;
        }
    }
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not authenticated']);
        exit;
    } else {
        header('Location: login.php?redirect=artist-chat');
        exit;
    }
}

// Initialize variables
$error = null;
$room = null;
$membership_status = 'none'; // none, pending, member, admin
$is_premium_user = false;
$member_count = 0;
$is_banned = false;

// Check if user is banned from the room or globally
$ban_info = checkUserBan($pdo, $_SESSION['user_id'], $room_id);
$is_banned = $ban_info['is_banned'];
$ban_reason = $ban_info['reason'];
$ban_expiry = $ban_info['expires_at'];

// Check premium status
$is_premium_user = checkPremiumStatus($pdo, $_SESSION['user_id']);

// Get room information
try {
    // Ensure we have a valid room ID
    if (!$room_id) {
        throw new Exception("Invalid room ID");
    }
    
    // Get room details
    $stmt = $pdo->prepare("SELECT * FROM artist_chat_rooms WHERE id = ? AND is_active = 1");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$room) {
        throw new Exception("Chat room not found or inactive");
    }
    
    // Check if this is a premium room and user has access
    if (isset($room['premium_only']) && $room['premium_only'] && !$is_premium_user) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'This is a premium room. Please upgrade to premium to access.']);
            exit;
        } else {
            header('Location: premium.php?redirect=' . urlencode('artist-chat-room.php?id=' . $room_id));
            exit;
        }
    }
    
    // Check if user is a member of this room
    $stmt = $pdo->prepare("SELECT role FROM artist_user_room_memberships WHERE user_id = ? AND room_id = ?");
    $stmt->execute([$_SESSION['user_id'], $room_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($membership) {
        $membership_status = $membership['role'];
    } else {
        // If room is public, automatically make them a member
        if ($room['type'] === 'public') {
            $stmt = $pdo->prepare("INSERT INTO artist_user_room_memberships (user_id, room_id, role, joined_at) VALUES (?, ?, 'member', NOW())");
            $stmt->execute([$_SESSION['user_id'], $room_id]);
            $membership_status = 'member';
        }
    }
    
    // Get room member count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM artist_user_room_memberships WHERE room_id = ?");
    $stmt->execute([$room_id]);
    $member_count = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $error = $e->getMessage();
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

// Include header
include 'components/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($room['name'] ?? 'Artist Chat Room'); ?> - Sursawa Khasi Chat</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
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
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }
        
        .chat-container {
            display: flex;
            flex-direction: column;
            height: 500px;
        }
        
        .message-list {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }
        
        .message {
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
        }
        
        .message-bubble {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
            margin-bottom: 5px;
        }
        
        .message-bubble.received {
            background-color: #E2E8F0;
            color: #2D3748;
            border-radius: 18px 18px 18px 0;
            align-self: flex-start;
        }
        
        .message-bubble.sent {
            background-color: #4EC9D3;
            color: white;
            border-radius: 18px 18px 0 18px;
            align-self: flex-end;
            margin-left: auto;
        }
        
        .message-bubble.system {
            background-color: #F9A826;
            color: white;
            border-radius: 18px;
            align-self: center;
            text-align: center;
            max-width: 80%;
        }
        
        .message-info {
            font-size: 12px;
            color: #718096;
            margin-top: 2px;
        }
        
        .message-info.sent {
            text-align: right;
        }
        
        .message-form {
            display: flex;
            padding: 10px;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        
        .message-input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            margin-right: 10px;
            font-family: inherit;
        }
        
        .message-submit {
            background-color: #4EC9D3;
            color: white;
            border: none;
            border-radius: 20px;
            padding: 10px 20px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .message-submit:hover {
            background-color: #3BB4C1;
        }
        
        .action-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            margin: 0 2px;
            border-radius: 50%;
            transition: background-color 0.2s;
        }
        
        .action-btn:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .emoji-button {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 10px;
            margin-right: 5px;
        }
        
        .edit-mode .message-bubble.own {
            border: 2px dashed #4EC9D3;
            cursor: pointer;
        }
        
        .delete-mode .message-bubble.own {
            border: 2px dashed #EF4444;
            cursor: pointer;
        }
        
        /* Context menu styles */
        .context-menu {
            display: none;
            position: absolute;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            overflow: hidden;
            min-width: 180px;
        }
        
        .context-menu.active {
            display: block;
        }
        
        .context-menu-item {
            padding: 12px 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: background-color 0.2s;
        }
        
        .context-menu-item:hover {
            background-color: #f5f5f5;
        }
        
        .context-menu-item .emoji {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .context-menu-item.danger {
            color: #EF4444;
        }
        
        .context-menu-divider {
            height: 1px;
            background-color: #e5e5e5;
            margin: 4px 0;
        }
        
        .emoji-picker {
            position: absolute;
            bottom: 70px;
            right: 10px;
            background-color: white;
            padding: 10px;
            margin-right: 5px;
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
        
        .error-container {
            text-align: center;
            padding: 40px 20px;
        }
        
        .error-icon {
            font-size: 48px;
            color: #EF4444;
            margin-bottom: 20px;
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
            display: inline-block;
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
            display: inline-block;
        }
        
        .btn-secondary:hover {
            background-color: #E59819;
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100">
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-6">
        <div class="flex items-center mb-4">
            <a href="artist-chat.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] flex items-center mr-4">
                <span class="material-icons mr-1">arrow_back</span> Back to Artist Rooms
            </a>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($room['name'] ?? 'Artist Chat Room'); ?></h1>
        </div>
        
        <?php if ($error): ?>
        <!-- Error message -->
        <div class="error-container glassmorphism p-8">
            <div class="error-icon">❌</div>
            <h2 class="text-xl font-bold mb-2 text-gray-800">Error</h2>
            <p class="text-gray-600 mb-6"><?php echo htmlspecialchars($error); ?></p>
            <a href="artist-chat.php" class="btn-primary">Return to Artist Chat Rooms</a>
        </div>
        <?php elseif ($is_banned): ?>
        <!-- Ban notification -->
        <div class="glassmorphism p-6 mb-8 border-l-4 border-red-500">
            <h3 class="text-xl font-bold mb-2 text-red-600">Access Restricted</h3>
            <p class="text-gray-700 mb-2">Your access to this chat room has been restricted.</p>
            <p class="text-gray-600 mb-1"><strong>Reason:</strong> <?php echo htmlspecialchars($ban_reason); ?></p>
            <?php if ($ban_expiry): ?>
            <p class="text-gray-600"><strong>Restriction ends:</strong> <?php echo date('F j, Y, g:i a', strtotime($ban_expiry)); ?></p>
            <?php else: ?>
            <p class="text-gray-600"><strong>Restriction type:</strong> Permanent</p>
            <?php endif; ?>
            <p class="mt-4 text-sm text-gray-500">If you believe this is an error, please contact the site administrators.</p>
            <a href="artist-chat.php" class="btn-primary mt-4">Return to Artist Chat Rooms</a>
        </div>
        <?php else: ?>
        <div class="glassmorphism">
            <!-- Chat room header -->
            <div class="bg-[#4EC9D3] text-white p-4 flex items-center justify-between">
                <div class="flex items-center">
                    <span class="material-icons mr-2">
                        <?php if ($room['type'] === 'public'): ?>public<?php elseif ($room['type'] === 'private'): ?>lock<?php else: ?>group<?php endif; ?>
                    </span>
                    <div>
                        <h2 class="font-bold"><?php echo htmlspecialchars($room['name']); ?></h2>
                        <div class="text-sm opacity-80">
                            <?php echo $member_count; ?> member<?php echo $member_count !== 1 ? 's' : ''; ?> • 
                            <?php echo ucfirst($room['type']); ?> room
                        </div>
                    </div>
                </div>
                <div class="chat-actions flex items-center">
                    <button type="button" class="action-btn" id="editModeBtn" title="Edit Messages">✏️</button>
                    <button type="button" class="action-btn" id="deleteModeBtn" title="Delete Messages">🗑️</button>
                    <button type="button" class="action-btn" id="leaveRoomBtn" title="Leave Room">🚪</button>
                    <div class="relative" id="roomSettingsDropdown">
                        <button type="button" class="action-btn" id="roomSettingsBtn">
                            <span class="material-icons cursor-pointer">more_vert</span>
                        </button>
                        <div class="dropdown-menu hidden absolute right-0 top-full mt-2 bg-white shadow-lg rounded-lg z-10 w-48" id="roomSettingsMenu">
                            <ul class="py-2">
                                <li><a href="#" class="block px-4 py-2 text-gray-800 hover:bg-gray-100" id="toggleEditMode">✏️ Edit Messages</a></li>
                                <li><a href="#" class="block px-4 py-2 text-gray-800 hover:bg-gray-100" id="toggleDeleteMode">🗑️ Delete Messages</a></li>
                                <li><hr class="my-1 border-gray-200"></li>
                                <li><a href="#" class="block px-4 py-2 text-red-600 hover:bg-gray-100" id="leaveRoom">🚪 Leave Room</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($membership_status === 'none' && $room['type'] !== 'public'): ?>
                <!-- Join request for non-public rooms -->
                <div class="p-8 text-center">
                    <div class="text-6xl mb-4 text-gray-400">🔒</div>
                    <h3 class="text-xl font-bold mb-2 text-gray-700">Private Room</h3>
                    <p class="text-gray-600 mb-6">You need to join this room to view and send messages.</p>
                    
                    <?php if ($room['type'] === 'premium' && !$is_premium_user): ?>
                    <div class="bg-yellow-100 text-yellow-800 p-4 rounded-lg mb-4">
                        <p><strong>Premium Room:</strong> This room is only available to premium members.</p>
                    </div>
                    <a href="premium.php" class="btn-secondary">Upgrade to Premium</a>
                    <?php else: ?>
                    <form method="post" action="artist-chat-room.php?id=<?php echo $room_id; ?>&action=join">
                        <button type="submit" name="join" value="1" class="btn-primary">Request to Join</button>
                    </form>
                    <?php endif; ?>
                </div>
            <?php elseif ($membership_status === 'pending'): ?>
                <!-- Pending join request -->
                <div class="p-8 text-center">
                    <div class="text-6xl mb-4 text-gray-400">⏳</div>
                    <h3 class="text-xl font-bold mb-2 text-gray-700">Request Pending</h3>
                    <p class="text-gray-600 mb-6">Your request to join this room is pending approval.</p>
                    <a href="artist-chat.php" class="btn-primary">Return to Artist Chat Rooms</a>
                </div>
            <?php else: ?>
                <!-- Simple placeholder for chat messages -->
                <div class="chat-container">
                    <div class="message-list" id="messageList">
                        <div class="text-center text-gray-500 my-10">
                            <div class="text-5xl mb-3">💬</div>
                            <p>Loading messages...</p>
                        </div>
                    </div>
                    
                    <!-- Message form -->
                    <div class="message-form">
                        <button type="button" class="emoji-button" id="emojiButton">😊</button>
                        <input type="text" class="message-input" id="messageInput" placeholder="Type your message..." autocomplete="off">
                        <button type="submit" class="message-submit" id="messageSend">Send</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Room description -->
        <div class="glassmorphism p-6 mt-6">
            <h3 class="text-xl font-bold mb-2">About this Room</h3>
            <?php if (!empty($room['description'])): ?>
            <p class="text-gray-700"><?php echo htmlspecialchars($room['description']); ?></p>
            <?php else: ?>
            <p class="text-gray-700">No description available for this room.</p>
            <?php endif; ?>
            
            <div class="mt-4 text-sm text-gray-500">
                <p><strong>Room Type:</strong> <?php echo ucfirst($room['type']); ?></p>
                <?php if ($room['created_at']): ?>
                <p><strong>Created:</strong> <?php echo date('F j, Y', strtotime($room['created_at'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Context Menu for Own Messages -->
    <div id="ownMessageContextMenu" class="context-menu">
        <div class="context-menu-item" id="ownContextMenuEdit">
            <span class="emoji">✏️</span> Edit Message
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-item" id="ownContextMenuReply">
            <span class="emoji">↩️</span> Reply
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-item danger" id="ownContextMenuDelete">
            <span class="emoji">🗑️</span> Delete Message
        </div>
    </div>
    
    <!-- Context Menu for Others' Messages -->
    <div id="otherMessageContextMenu" class="context-menu">
        <div class="context-menu-item" id="otherContextMenuReply">
            <span class="emoji">↩️</span> Reply
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-item" id="otherContextMenuReport">
            <span class="emoji">🚩</span> Report Message
        </div>
    </div>
    
    <!-- Include footer with glassmorphism theme -->
    <?php include 'components/footer.php'; ?>
    
    <?php if (!$error && !$is_banned && in_array($membership_status, ['member', 'admin'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const messageList = document.getElementById('messageList');
            const messageInput = document.getElementById('messageInput');
            const messageSend = document.getElementById('messageSend');
            const roomId = <?php echo $room_id; ?>;
            
            // Load messages
            function loadMessages() {
                // Use a relative path that works regardless of server configuration
                fetch(`artist-chat-messages.php?room_id=${roomId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        return response.text();
                    })
                    .then(html => {
                        if (html) {
                            messageList.innerHTML = html;
                            messageList.scrollTop = messageList.scrollHeight;
                        }
                    })
                    .catch(error => {
                        console.error('Error loading messages:', error);
                        messageList.innerHTML = '<div class="text-center text-red-500 my-10">Error loading messages. Please try again.</div>';
                    });
            }
            
            // Load initial messages
            loadMessages();
            
            // Set up message sending
            messageSend.addEventListener('click', function() {
                const message = messageInput.value.trim();
                if (message) {
                    const formData = new FormData();
                    formData.append('message', message);
                    
                    fetch(`artist-chat-room.php?id=${roomId}`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data && data.success) {
                            messageInput.value = '';
                            loadMessages();
                        } else {
                            alert((data && data.error) ? data.error : 'Failed to send message');
                        }
                    })
                    .catch(error => {
                        console.error('Error sending message:', error);
                        alert('Failed to send message. Please try again.');
                    });
                }
            });
            
            // Allow Enter key to send messages
            messageInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    messageSend.click();
                }
            });
            
            // Set up periodic refresh
            setInterval(loadMessages, 10000); // Refresh every 10 seconds
            
            // Room settings dropdown toggle
            const roomSettingsBtn = document.getElementById('roomSettingsBtn');
            const roomSettingsMenu = document.getElementById('roomSettingsMenu');
            
            roomSettingsBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                roomSettingsMenu.classList.toggle('hidden');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function() {
                roomSettingsMenu.classList.add('hidden');
            });
            
            // Edit mode functionality
            const editModeBtn = document.getElementById('editModeBtn');
            const toggleEditMode = document.getElementById('toggleEditMode');
            let editMode = false;
            
            function toggleEdit() {
                editMode = !editMode;
                if (editMode) {
                    messageList.classList.add('edit-mode');
                    messageList.classList.remove('delete-mode');
                    alert('✏️ Edit mode activated. Click on your messages to edit them.');
                } else {
                    messageList.classList.remove('edit-mode');
                    alert('Edit mode deactivated.');
                }
            }
            
            editModeBtn.addEventListener('click', toggleEdit);
            toggleEditMode.addEventListener('click', function(e) {
                e.preventDefault();
                toggleEdit();
                roomSettingsMenu.classList.add('hidden');
            });
            
            // Delete mode functionality
            const deleteModeBtn = document.getElementById('deleteModeBtn');
            const toggleDeleteMode = document.getElementById('toggleDeleteMode');
            let deleteMode = false;
            
            function toggleDelete() {
                deleteMode = !deleteMode;
                if (deleteMode) {
                    messageList.classList.add('delete-mode');
                    messageList.classList.remove('edit-mode');
                    alert('🗑️ Delete mode activated. Click on your messages to delete them.');
                } else {
                    messageList.classList.remove('delete-mode');
                    alert('Delete mode deactivated.');
                }
            }
            
            deleteModeBtn.addEventListener('click', toggleDelete);
            toggleDeleteMode.addEventListener('click', function(e) {
                e.preventDefault();
                toggleDelete();
                roomSettingsMenu.classList.add('hidden');
            });
            
            // Leave room functionality
            const leaveRoomBtn = document.getElementById('leaveRoomBtn');
            const leaveRoom = document.getElementById('leaveRoom');
            
            function confirmLeaveRoom() {
                if (confirm('🚪 Are you sure you want to leave this artist room? You may need to request access again to rejoin.')) {
                    window.location.href = `artist-chat-room.php?id=${roomId}&action=leave`;
                }
            }
            
            leaveRoomBtn.addEventListener('click', confirmLeaveRoom);
            leaveRoom.addEventListener('click', function(e) {
                e.preventDefault();
                confirmLeaveRoom();
            });
            
            // Context menu functionality
            const ownMessageContextMenu = document.getElementById('ownMessageContextMenu');
            const otherMessageContextMenu = document.getElementById('otherMessageContextMenu');
            
            // Own message context menu items
            const ownContextMenuEdit = document.getElementById('ownContextMenuEdit');
            const ownContextMenuReply = document.getElementById('ownContextMenuReply');
            const ownContextMenuDelete = document.getElementById('ownContextMenuDelete');
            
            // Other message context menu items
            const otherContextMenuReply = document.getElementById('otherContextMenuReply');
            const otherContextMenuReport = document.getElementById('otherContextMenuReport');
            
            let activeMessageElement = null;
            let longPressTimer;
            const longPressDuration = 500; // 500ms for long press
            
            // Function to show context menu based on message ownership
            function showContextMenu(x, y, messageElement) {
                activeMessageElement = messageElement;
                
                // Determine which context menu to show
                const isOwnMessage = messageElement.classList.contains('own');
                const contextMenu = isOwnMessage ? ownMessageContextMenu : otherMessageContextMenu;
                
                // Position the context menu
                contextMenu.style.left = `${x}px`;
                contextMenu.style.top = `${y}px`;
                contextMenu.classList.add('active');
                
                // Hide the other context menu
                if (isOwnMessage) {
                    otherMessageContextMenu.classList.remove('active');
                } else {
                    ownMessageContextMenu.classList.remove('active');
                }
                
                // Ensure menu stays within viewport
                const rect = contextMenu.getBoundingClientRect();
                const viewportWidth = window.innerWidth;
                const viewportHeight = window.innerHeight;
                
                if (rect.right > viewportWidth) {
                    contextMenu.style.left = `${x - rect.width}px`;
                }
                
                if (rect.bottom > viewportHeight) {
                    contextMenu.style.top = `${y - rect.height}px`;
                }
            }
            
            // Function to hide all context menus
            function hideContextMenus() {
                ownMessageContextMenu.classList.remove('active');
                otherMessageContextMenu.classList.remove('active');
                activeMessageElement = null;
            }
            
            // Handle right-click on messages (desktop)
            messageList.addEventListener('contextmenu', function(e) {
                e.preventDefault(); // Prevent default context menu for all messages in the chat
                
                const messageBubble = e.target.closest('.message-bubble');
                if (!messageBubble) {
                    return;
                }
                
                // Show the appropriate context menu for any message
                showContextMenu(e.pageX, e.pageY, messageBubble);
            });
            
            // Handle long-press on messages (mobile)
            messageList.addEventListener('touchstart', function(e) {
                const messageBubble = e.target.closest('.message-bubble');
                if (messageBubble) {
                    longPressTimer = setTimeout(() => {
                        const touch = e.touches[0];
                        showContextMenu(touch.pageX, touch.pageY, messageBubble);
                    }, longPressDuration);
                }
            });
            
            messageList.addEventListener('touchend', function() {
                clearTimeout(longPressTimer);
            });
            
            messageList.addEventListener('touchmove', function() {
                clearTimeout(longPressTimer);
            });
            
            // Hide context menus when clicking elsewhere
            document.addEventListener('click', function(e) {
                if (!ownMessageContextMenu.contains(e.target) && !otherMessageContextMenu.contains(e.target)) {
                    hideContextMenus();
                }
            });
            
            // Handle own message context menu actions
            ownContextMenuEdit.addEventListener('click', function() {
                if (!activeMessageElement) return;
                
                const messageId = activeMessageElement.dataset.messageId;
                const messageText = activeMessageElement.querySelector('.message-text').textContent;
                const newMessage = prompt('Edit your message:', messageText);
                
                if (newMessage !== null && newMessage.trim() !== '' && newMessage !== messageText) {
                    // Send edit request
                    const formData = new FormData();
                    formData.append('message_id', messageId);
                    formData.append('new_message', newMessage);
                    
                    fetch(`artist-chat-room.php?id=${roomId}&action=edit_message`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            loadMessages();
                        } else {
                            alert(data.error || 'Failed to update message');
                        }
                    })
                    .catch(error => {
                        console.error('Error updating message:', error);
                        alert('Failed to update message. Please try again.');
                    });
                }
                
                hideContextMenus();
            });
            
            // Reply function for own messages
            ownContextMenuReply.addEventListener('click', function() {
                if (!activeMessageElement) return;
                
                const messageText = activeMessageElement.querySelector('.message-text').textContent;
                messageInput.value = `> ${messageText.substring(0, 30)}${messageText.length > 30 ? '...' : ''}
`;
                messageInput.focus();
                
                hideContextMenus();
            });
            
            // Delete function for own messages
            ownContextMenuDelete.addEventListener('click', function() {
                if (!activeMessageElement) return;
                
                const messageId = activeMessageElement.dataset.messageId;
                
                if (confirm('Are you sure you want to delete this message?')) {
                    // Send delete request
                    const formData = new FormData();
                    formData.append('message_id', messageId);
                    
                    fetch(`artist-chat-room.php?id=${roomId}&action=delete_message`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            loadMessages();
                        } else {
                            alert(data.error || 'Failed to delete message');
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting message:', error);
                        alert('Failed to delete message. Please try again.');
                    });
                }
                
                hideContextMenus();
            });
            
            // Reply function for other users' messages
            otherContextMenuReply.addEventListener('click', function() {
                if (!activeMessageElement) return;
                
                const messageText = activeMessageElement.querySelector('.message-text').textContent;
                const userName = activeMessageElement.closest('.message').querySelector('.message-info').textContent.split('•')[0].trim();
                messageInput.value = `@${userName}: ${messageText.substring(0, 30)}${messageText.length > 30 ? '...' : ''}
`;
                messageInput.focus();
                
                hideContextMenus();
            });
            
            // Report function for other users' messages
            otherContextMenuReport.addEventListener('click', function() {
                if (!activeMessageElement) return;
                
                const messageId = activeMessageElement.dataset.messageId;
                const reason = prompt('Why are you reporting this message?', 'Inappropriate content');
                
                if (reason !== null) {
                    // Send report request
                    const formData = new FormData();
                    formData.append('message_id', messageId);
                    formData.append('reason', reason);
                    
                    fetch(`artist-chat-room.php?id=${roomId}&action=flag_message`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Message reported successfully');
                        } else {
                            alert(data.error || 'Failed to report message');
                        }
                    })
                    .catch(error => {
                        console.error('Error reporting message:', error);
                        alert('Failed to report message. Please try again.');
                    });
                }
                
                hideContextMenus();
            });
            
            // We've replaced this with the WhatsApp-style context menu above
        });
    </script>
    <?php endif; ?>
</body>
</html>