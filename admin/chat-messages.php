<?php
// Start session
session_start();

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Use index.php which has the login form instead of redirecting to login.php
    header('Location: index.php');
    exit;
}

// Include database configuration
require_once '../db/config.php';

// Set page title
$page_title = "Chat Messages Management | Admin Dashboard";
$active_page = 'chat-management';

// Initialize variables
$success_message = '';
$error_message = '';
$filter = $_GET['filter'] ?? '';
$room_id = $_GET['room_id'] ?? null;
$user_id = $_GET['user_id'] ?? null;
$action = $_GET['action'] ?? '';
$message_id = $_GET['id'] ?? null;

// Handle actions
if ($action === 'delete' && $message_id) {
    try {
        // Get message details for logging
        $stmt = $pdo->prepare("SELECT m.message, m.user_id, u.username, r.name as room_name, r.id as room_id 
                            FROM chat_messages m 
                            JOIN users u ON m.user_id = u.id 
                            JOIN chat_rooms r ON m.room_id = r.id 
                            WHERE m.id = ?");
        $stmt->execute([$message_id]);
        $message_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($message_data) {
            // Delete the message
            $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE id = ?");
            $stmt->execute([$message_id]);
            
            // Log the action
            $log_details = "Deleted message from {$message_data['username']} in room {$message_data['room_name']}: \"{$message_data['message']}\"";
            $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                VALUES ('delete_message', ?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], $message_data['user_id'], $message_data['room_id'], $log_details]);
            
            $success_message = "Message deleted successfully";
        } else {
            $error_message = "Message not found";
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Handle review flagged message
if ($action === 'review' && $message_id) {
    $review_action = $_GET['review_action'] ?? '';
    
    if ($review_action === 'dismiss' || $review_action === 'delete') {
        try {
            // Get flag details
            $stmt = $pdo->prepare("SELECT f.*, m.message, m.user_id, u.username, r.name as room_name, r.id as room_id 
                                FROM chat_flagged_messages f 
                                JOIN chat_messages m ON f.message_id = m.id 
                                JOIN users u ON m.user_id = u.id 
                                JOIN chat_rooms r ON m.room_id = r.id 
                                WHERE f.message_id = ? AND f.status = 'pending'");
            $stmt->execute([$message_id]);
            $flag_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($flag_data) {
                // Update flag status
                $stmt = $pdo->prepare("UPDATE chat_flagged_messages 
                                    SET status = ?, reviewed_by = ?, reviewed_at = NOW() 
                                    WHERE message_id = ? AND status = 'pending'");
                $stmt->execute([$review_action === 'dismiss' ? 'dismissed' : 'reviewed', $_SESSION['user_id'], $message_id]);
                
                // If action is delete, delete the message
                if ($review_action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE id = ?");
                    $stmt->execute([$message_id]);
                }
                
                // Log the action
                $action_type = $review_action === 'dismiss' ? 'dismiss_flag' : 'delete_flagged';
                $log_details = ($review_action === 'dismiss' ? "Dismissed flag" : "Deleted flagged message") . 
                               " from {$flag_data['username']} in room {$flag_data['room_name']}: \"{$flag_data['message']}\"";
                
                $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                    (action, performed_by, target_user_id, target_message_id, target_room_id, details, performed_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$action_type, $_SESSION['user_id'], $flag_data['user_id'], $message_id, $flag_data['room_id'], $log_details]);
                
                $success_message = $review_action === 'dismiss' ? "Flag dismissed successfully" : "Flagged message deleted successfully";
            } else {
                $error_message = "Flagged message not found or already reviewed";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Invalid review action";
    }
}

// Build query based on filters
$params = [];
$query = "SELECT m.*, 
         u.username, 
         r.name as room_name, 
         (SELECT COUNT(*) FROM chat_flagged_messages WHERE message_id = m.id AND status = 'pending') as flag_count 
         FROM chat_messages m 
         JOIN users u ON m.user_id = u.id 
         JOIN chat_rooms r ON m.room_id = r.id";

$where_clauses = [];

// Apply filters
if ($filter === 'flagged') {
    $where_clauses[] = "EXISTS (SELECT 1 FROM chat_flagged_messages WHERE message_id = m.id AND status = 'pending')";
}

if ($room_id) {
    $where_clauses[] = "m.room_id = ?";
    $params[] = $room_id;
}

if ($user_id) {
    $where_clauses[] = "m.user_id = ?";
    $params[] = $user_id;
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY m.created_at DESC LIMIT 500";

// Fetch messages
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $messages = [];
}

// Get rooms for filter dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM chat_rooms ORDER BY name");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $rooms = [];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Chat Messages Management</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="chat-management.php">Chat Management</a></li>
        <li class="breadcrumb-item active">Messages</li>
    </ol>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-1"></i>
            Filter Messages
        </div>
        <div class="card-body">
            <form method="get" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="filter" class="form-label">Message Type</label>
                    <select class="form-select" id="filter" name="filter">
                        <option value="" <?php echo $filter === '' ? 'selected' : ''; ?>>All Messages</option>
                        <option value="flagged" <?php echo $filter === 'flagged' ? 'selected' : ''; ?>>Flagged Messages</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="room_id" class="form-label">Chat Room</label>
                    <select class="form-select" id="room_id" name="room_id">
                        <option value="">All Rooms</option>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>" <?php echo $room_id == $room['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($room['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="user_id" class="form-label">User ID</label>
                    <input type="text" class="form-control" id="user_id" name="user_id" value="<?php echo htmlspecialchars($user_id ?? ''); ?>" placeholder="Filter by user ID">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-1"></i> Apply Filters
                    </button>
                    <a href="chat-messages.php" class="btn btn-secondary">
                        <i class="fas fa-redo me-1"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Messages List -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-comments me-1"></i>
            Chat Messages
            <?php if ($filter === 'flagged'): ?>
                <span class="badge bg-warning text-dark ms-2">Flagged</span>
            <?php endif; ?>
            <?php if ($room_id): ?>
                <?php 
                $room_name = '';
                foreach ($rooms as $room) {
                    if ($room['id'] == $room_id) {
                        $room_name = $room['name'];
                        break;
                    }
                }
                ?>
                <span class="badge bg-info ms-2"><?php echo htmlspecialchars($room_name); ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($messages)): ?>
                <p class="text-muted">No messages found matching your criteria</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="messagesTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Room</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr <?php echo $message['flag_count'] > 0 ? 'class="table-warning"' : ''; ?>>
                                    <td><?php echo $message['id']; ?></td>
                                    <td>
                                        <a href="chat-messages.php?user_id=<?php echo $message['user_id']; ?>">
                                            <?php echo htmlspecialchars($message['username']); ?>
                                        </a>
                                        <br>
                                        <small class="text-muted">ID: <?php echo $message['user_id']; ?></small>
                                    </td>
                                    <td>
                                        <a href="chat-messages.php?room_id=<?php echo $message['room_id']; ?>">
                                            <?php echo htmlspecialchars($message['room_name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($message['message']); ?></td>
                                    <td>
                                        <?php if ($message['flag_count'] > 0): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-flag me-1"></i> Flagged (<?php echo $message['flag_count']; ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y g:i a', strtotime($message['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <?php if ($message['flag_count'] > 0): ?>
                                                <a href="chat-messages.php?action=review&id=<?php echo $message['id']; ?>&review_action=dismiss" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to dismiss the flag?');">
                                                    <i class="fas fa-check"></i> Dismiss
                                                </a>
                                                <a href="chat-messages.php?action=review&id=<?php echo $message['id']; ?>&review_action=delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            <?php else: ?>
                                                <a href="chat-messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Page level scripts -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTable
        if (document.getElementById('messagesTable')) {
            new DataTable('#messagesTable', {
                order: [[5, 'desc']],
                pageLength: 25
            });
        }
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
