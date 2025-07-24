<?php
// Start session
session_start();

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Use index.php which has the login form instead of redirecting to login.php
    header('Location: index.php');
    exit;
}

// Include database configuration and ChatRoomManager
require_once '../db/config.php';
require_once '../includes/ChatRoomManager.php';

// Initialize ChatRoomManager
$chatRoomManager = new ChatRoomManager($pdo);

// Set page title
$page_title = "Chat Room Management | Admin Dashboard";
$active_page = 'chat-management';

// Handle room creation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_room'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = 'Invalid CSRF token';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'public';
        $max_members = (int)($_POST['max_members'] ?? 0);
        
        // Validate input
        if (empty($name)) {
            $error_message = 'Room name is required';
        } else {
            // Create new room
            $result = $chatRoomManager->createRoom($name, $description, $_SESSION['user_id'], $type, $max_members);
            if ($result['status'] === 'success') {
                $success_message = 'Room created successfully';
                // Redirect to the newly created room
                header('Location: chat-rooms.php?id=' . $result['room_id']);
                exit();
            } else {
                $error_message = $result['message'];
            }
        }
    }
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get room ID from URL parameter
$room_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';
$message_id = isset($_GET['message_id']) ? intval($_GET['message_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$success_message = '';
$error_message = '';

// Get all chat rooms
$all_rooms = [];
try {
    $stmt = $pdo->query("SELECT * FROM chat_rooms ORDER BY name");
    $all_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error loading chat rooms: " . $e->getMessage();
}

// Check if room exists
if ($room_id) {
    $stmt = $pdo->prepare("SELECT * FROM chat_rooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$room) {
        $error_message = "Room not found";
        $room_id = 0;
    }
}

// Handle actions
if ($action && $room_id) {
    switch ($action) {
        case 'delete_message':
            if ($message_id) {
                try {
                    // Get message details for logging
                    $stmt = $pdo->prepare("SELECT m.message, m.user_id, u.username 
                                        FROM chat_messages m 
                                        JOIN users u ON m.user_id = u.id 
                                        WHERE m.id = ?");
                    $stmt->execute([$message_id]);
                    $message_data = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($message_data) {
                        // Delete the message
                        $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE id = ?");
                        $stmt->execute([$message_id]);
                        
                        // Log the action
                        $log_details = "Deleted message from {$message_data['username']} in room {$room['name']}: \"{$message_data['message']}\"";
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('delete_message', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $message_data['user_id'], $room_id, $log_details]);
                        
                        $success_message = "Message deleted successfully";
                    } else {
                        $error_message = "Message not found";
                    }
                } catch (PDOException $e) {
                    $error_message = "Error deleting message: " . $e->getMessage();
                }
            }
            break;
            
        case 'remove_user':
            if ($user_id) {
                try {
                    // Get user details for logging
                    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $username = $stmt->fetchColumn();
                    
                    if ($username) {
                        // Remove user from room
                        $stmt = $pdo->prepare("DELETE FROM chat_room_members WHERE room_id = ? AND user_id = ?");
                        $stmt->execute([$room_id, $user_id]);
                        
                        // Log the action
                        $log_details = "Removed user {$username} from room {$room['name']}";
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('remove_user', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                        
                        $success_message = "User removed from room successfully";
                    } else {
                        $error_message = "User not found";
                    }
                } catch (PDOException $e) {
                    $error_message = "Error removing user: " . $e->getMessage();
                }
            }
            break;
            
        case 'approve_user':
            if ($user_id) {
                try {
                    // Get user details for logging
                    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $username = $stmt->fetchColumn();
                    
                    if ($username) {
                        // Approve user's membership
                        $stmt = $pdo->prepare("UPDATE chat_room_members SET status = 'member' WHERE room_id = ? AND user_id = ? AND status = 'pending'");
                        $stmt->execute([$room_id, $user_id]);
                        
                        if ($stmt->rowCount() > 0) {
                            // Log the action
                            $log_details = "Approved user {$username} to join room {$room['name']}";
                            $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                                (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                                VALUES ('approve_user', ?, ?, ?, ?, NOW())");
                            $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                            
                            $success_message = "User approved successfully";
                        } else {
                            $error_message = "User not found or already approved";
                        }
                    } else {
                        $error_message = "User not found";
                    }
                } catch (PDOException $e) {
                    $error_message = "Error approving user: " . $e->getMessage();
                }
            }
            break;
            
        case 'update_room':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $name = trim($_POST['name'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    $join_type = $_POST['join_type'] ?? 'open';
                    $premium_only = isset($_POST['premium_only']) ? 1 : 0;
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    
                    if (empty($name)) {
                        throw new Exception("Room name cannot be empty");
                    }
                    
                    // Update room details
                    $stmt = $pdo->prepare("UPDATE chat_rooms 
                                        SET name = ?, description = ?, join_type = ?, 
                                            premium_only = ?, is_active = ? 
                                        WHERE id = ?");
                    $stmt->execute([$name, $description, $join_type, $premium_only, $is_active, $room_id]);
                    
                    // Log the action
                    $log_details = "Updated room settings for {$room['name']}";
                    $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                        (action, performed_by, target_room_id, details, performed_at) 
                        VALUES ('update_room', ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $room_id, $log_details]);
                    
                    $success_message = "Room updated successfully";
                    
                    // Refresh room data
                    $stmt = $pdo->prepare("SELECT * FROM chat_rooms WHERE id = ?");
                    $stmt->execute([$room_id]);
                    $room = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $error_message = "Error updating room: " . $e->getMessage();
                }
            }
            break;
    }
}

// Get room messages if room exists
$messages = [];
if ($room_id) {
    try {
        $stmt = $pdo->prepare("SELECT m.*, u.username, u.full_name 
                            FROM chat_messages m 
                            LEFT JOIN users u ON m.user_id = u.id 
                            WHERE m.room_id = ? 
                            ORDER BY m.created_at DESC 
                            LIMIT 100");
        $stmt->execute([$room_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Error loading messages: " . $e->getMessage();
    }
    
    // Get room members
    try {
        $stmt = $pdo->prepare("SELECT m.*, u.username, u.full_name, u.email 
                            FROM chat_room_members m 
                            JOIN users u ON m.user_id = u.id 
                            WHERE m.room_id = ? 
                            ORDER BY m.status, m.joined_at DESC");
        $stmt->execute([$room_id]);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Error loading members: " . $e->getMessage();
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">
        <?php if ($room_id): ?>
            Chat Room: <?php echo htmlspecialchars($room['name']); ?>
        <?php else: ?>
            Chat Room Management
            <button type="button" class="btn btn-primary btn-sm ms-3" data-bs-toggle="modal" data-bs-target="#createRoomModal">
                <i class="fas fa-plus me-1"></i> Create New Room
            </button>
        <?php endif; ?>
    </h1>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <?php if (!$room_id): ?>
        <!-- Display all available chat rooms -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-comments me-1"></i>
                    Available Chat Rooms
                </div>
                <a href="chat-management.php" class="btn btn-sm btn-outline-secondary">Back to Chat Management</a>
            </div>
            <div class="card-body">
                <?php if (empty($all_rooms)): ?>
                    <p class="text-muted">No chat rooms available.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Join Type</th>
                                    <th>Premium Only</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_rooms as $room_item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($room_item['name']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($room_item['description'] ?? '', 0, 50)) . (strlen($room_item['description'] ?? '') > 50 ? '...' : ''); ?></td>
                                        <td>
                                            <?php 
                                            switch ($room_item['join_type'] ?? 'open') {
                                                case 'open':
                                                    echo '<span class="badge bg-success">Open</span>';
                                                    break;
                                                case 'approval':
                                                    echo '<span class="badge bg-warning text-dark">Approval Required</span>';
                                                    break;
                                                case 'invite':
                                                    echo '<span class="badge bg-danger">Invite Only</span>';
                                                    break;
                                                default:
                                                    echo '<span class="badge bg-secondary">Unknown</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo ($room_item['premium_only'] ?? 0) ? '<span class="badge bg-info">Premium</span>' : '<span class="badge bg-secondary">All Users</span>'; ?>
                                        </td>
                                        <td>
                                            <?php echo ($room_item['is_active'] ?? 1) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>'; ?>
                                        </td>
                                        <td>
                                            <a href="?id=<?php echo $room_item['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-cog"></i> Manage
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-comments me-1"></i>
                            Messages
                        </div>
                        <a href="chat-rooms.php" class="btn btn-sm btn-outline-secondary">Back to Room List</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($messages)): ?>
                            <p class="text-muted">No messages in this room yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Message</th>
                                            <th>Time</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($messages as $message): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($message['user_id']): ?>
                                                        <?php echo htmlspecialchars($message['full_name'] ?: $message['username']); ?>
                                                    <?php else: ?>
                                                        <em>Anonymous</em>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($message['message']); ?></td>
                                                <td><?php echo date('M j, Y g:i a', strtotime($message['created_at'])); ?></td>
                                                <td>
                                                    <a href="?id=<?php echo $room_id; ?>&action=delete_message&message_id=<?php echo $message['id']; ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this message?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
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
            
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-cog me-1"></i>
                        Room Settings
                    </div>
                    <div class="card-body">
                        <form method="post" action="?id=<?php echo $room_id; ?>&action=update_room">
                            <div class="mb-3">
                                <label for="name" class="form-label">Room Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($room['name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($room['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="join_type" class="form-label">Join Type</label>
                                <select class="form-select" id="join_type" name="join_type">
                                    <option value="open" <?php echo ($room['join_type'] ?? '') === 'open' ? 'selected' : ''; ?>>Open (Anyone can join)</option>
                                    <option value="approval" <?php echo ($room['join_type'] ?? '') === 'approval' ? 'selected' : ''; ?>>Approval Required</option>
                                    <option value="invite" <?php echo ($room['join_type'] ?? '') === 'invite' ? 'selected' : ''; ?>>Invite Only</option>
                                </select>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="premium_only" name="premium_only" 
                                       <?php echo ($room['premium_only'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="premium_only">
                                    Premium Users Only
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?php echo ($room['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Update Room</button>
                        </form>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-users me-1"></i>
                        Room Members
                    </div>
                    <div class="card-body">
                        <?php if (empty($members)): ?>
                            <p class="text-muted">No members in this room yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($members as $member): ?>
                                            <tr>
                                                <td>
                                                    <?php echo htmlspecialchars($member['full_name'] ?: $member['username']); ?>
                                                    <small class="d-block text-muted"><?php echo htmlspecialchars($member['email']); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($member['status'] === 'pending'): ?>
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    <?php elseif ($member['status'] === 'admin'): ?>
                                                        <span class="badge bg-primary">Admin</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Member</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($member['status'] === 'pending'): ?>
                                                        <a href="?id=<?php echo $room_id; ?>&action=approve_user&user_id=<?php echo $member['user_id']; ?>" 
                                                           class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <a href="?id=<?php echo $room_id; ?>&action=remove_user&user_id=<?php echo $member['user_id']; ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('Are you sure you want to remove this user from the room?')">
                                                        <i class="fas fa-user-minus"></i>
                                                    </a>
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
        </div>
    <?php endif; ?>

<!-- Create Room Modal -->
<div class="modal fade" id="createRoomModal" tabindex="-1" aria-labelledby="createRoomModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createRoomModalLabel">Create New Chat Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="mb-3">
                        <label for="roomName" class="form-label">Room Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roomName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="roomDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="roomDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="roomType" class="form-label">Room Type</label>
                        <select class="form-select" id="roomType" name="type">
                            <option value="public">Public</option>
                            <option value="private">Private</option>
                            <option value="group">Group</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="maxMembers" class="form-label">Maximum Members (0 for unlimited)</label>
                        <input type="number" class="form-control" id="maxMembers" name="max_members" min="0" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_room" class="btn btn-primary">Create Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Script to handle room creation form validation
$(document).ready(function() {
    $('#createRoomModal').on('shown.bs.modal', function () {
        $('#roomName').trigger('focus');
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        const roomName = $('#roomName').val().trim();
        if (!roomName) {
            e.preventDefault();
            alert('Please enter a room name');
            return false;
        }
        return true;
    });
});
</script>

</div>

<?php include 'includes/footer.php'; ?>