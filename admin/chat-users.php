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
$page_title = "Chat Users Management | Admin Dashboard";
$active_page = 'chat-management';

// Initialize variables
$success_message = '';
$error_message = '';
$filter = $_GET['filter'] ?? '';
$room_id = $_GET['room_id'] ?? null;
$action = $_GET['action'] ?? '';
$user_id = $_GET['id'] ?? null;

// Handle actions
if ($action && $user_id) {
    try {
        // Get user details
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $username = $stmt->fetchColumn();
        
        if (!$username) {
            $error_message = "User not found";
        } else {
            switch ($action) {
                case 'ban':
                    // Ban user from all chat rooms or specific room
                    $reason = "Manual ban by administrator";
                    $duration = $_GET['duration'] ?? null;
                    $expires_at = $duration ? date('Y-m-d H:i:s', strtotime("+$duration days")) : null;
                    
                    $stmt = $pdo->prepare("INSERT INTO chat_banned_users 
                        (user_id, room_id, banned_by, reason, banned_at, expires_at) 
                        VALUES (?, ?, ?, ?, NOW(), ?)");
                    $stmt->execute([$user_id, $room_id, $_SESSION['user_id'], $reason, $expires_at]);
                    
                    // Log the action
                    $log_details = "Banned user $username" . ($room_id ? " from room #$room_id" : " from all chat rooms");
                    if ($expires_at) {
                        $log_details .= " until $expires_at";
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                        (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                        VALUES ('ban_user', ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                    
                    $success_message = "User banned successfully";
                    break;
                    
                case 'unban':
                    // Unban user
                    $stmt = $pdo->prepare("DELETE FROM chat_banned_users WHERE user_id = ? AND (room_id = ? OR room_id IS NULL)");
                    $stmt->execute([$user_id, $room_id]);
                    
                    // Log the action
                    $log_details = "Unbanned user $username" . ($room_id ? " from room #$room_id" : " from all chat rooms");
                    
                    $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                        (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                        VALUES ('unban_user', ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                    
                    $success_message = "User unbanned successfully";
                    break;
                    
                case 'approve':
                    // Approve join request
                    if ($room_id) {
                        $stmt = $pdo->prepare("UPDATE chat_room_members 
                            SET status = 'member', joined_by = ? 
                            WHERE room_id = ? AND user_id = ? AND status = 'pending'");
                        $stmt->execute([$_SESSION['user_id'], $room_id, $user_id]);
                        
                        // Log the action
                        $log_details = "Approved join request for user $username to room #$room_id";
                        
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('approve_join', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                        
                        $success_message = "Join request approved successfully";
                    } else {
                        $error_message = "Room ID is required for approval";
                    }
                    break;
                    
                case 'reject':
                    // Reject join request
                    if ($room_id) {
                        $stmt = $pdo->prepare("DELETE FROM chat_room_members 
                            WHERE room_id = ? AND user_id = ? AND status = 'pending'");
                        $stmt->execute([$room_id, $user_id]);
                        
                        // Log the action
                        $log_details = "Rejected join request for user $username to room #$room_id";
                        
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('reject_join', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                        
                        $success_message = "Join request rejected successfully";
                    } else {
                        $error_message = "Room ID is required for rejection";
                    }
                    break;
                    
                case 'make_mod':
                    // Make user a moderator
                    if ($room_id) {
                        // First ensure user is a member
                        $stmt = $pdo->prepare("UPDATE chat_room_members 
                            SET status = 'admin' 
                            WHERE room_id = ? AND user_id = ? AND status IN ('member', 'pending')");
                        $stmt->execute([$room_id, $user_id]);
                        
                        // Add to moderators table if not exists
                        $stmt = $pdo->prepare("INSERT IGNORE INTO chat_room_moderators 
                            (room_id, user_id, assigned_by, assigned_at) 
                            VALUES (?, ?, ?, NOW())");
                        $stmt->execute([$room_id, $user_id, $_SESSION['user_id']]);
                        
                        // Log the action
                        $log_details = "Made user $username a moderator of room #$room_id";
                        
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('add_moderator', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                        
                        $success_message = "User promoted to moderator successfully";
                    } else {
                        $error_message = "Room ID is required to assign moderator";
                    }
                    break;
                    
                case 'remove_mod':
                    // Remove moderator status
                    if ($room_id) {
                        // Update member status
                        $stmt = $pdo->prepare("UPDATE chat_room_members 
                            SET status = 'member' 
                            WHERE room_id = ? AND user_id = ? AND status = 'admin'");
                        $stmt->execute([$room_id, $user_id]);
                        
                        // Remove from moderators table
                        $stmt = $pdo->prepare("DELETE FROM chat_room_moderators 
                            WHERE room_id = ? AND user_id = ?");
                        $stmt->execute([$room_id, $user_id]);
                        
                        // Log the action
                        $log_details = "Removed moderator status from user $username for room #$room_id";
                        
                        $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                            (action, performed_by, target_user_id, target_room_id, details, performed_at) 
                            VALUES ('remove_moderator', ?, ?, ?, ?, NOW())");
                        $stmt->execute([$_SESSION['user_id'], $user_id, $room_id, $log_details]);
                        
                        $success_message = "Moderator status removed successfully";
                    } else {
                        $error_message = "Room ID is required to remove moderator";
                    }
                    break;
                    
                default:
                    $error_message = "Invalid action";
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Build query based on filters
$params = [];

if ($filter === 'pending') {
    // Pending join requests
    $query = "SELECT u.id, u.username, u.email, u.created_at as user_created_at, 
             crm.room_id, crm.status, crm.joined_at, 
             r.name as room_name 
             FROM chat_room_members crm 
             JOIN users u ON crm.user_id = u.id 
             JOIN chat_rooms r ON crm.room_id = r.id 
             WHERE crm.status = 'pending'";
             
    if ($room_id) {
        $query .= " AND crm.room_id = ?";
        $params[] = $room_id;
    }
    
    $query .= " ORDER BY crm.joined_at DESC";
} elseif ($filter === 'banned') {
    // Banned users
    $query = "SELECT u.id, u.username, u.email, u.created_at as user_created_at, 
             b.room_id, b.reason, b.banned_at, b.expires_at, 
             r.name as room_name, 
             admin.username as banned_by_name 
             FROM chat_banned_users b 
             JOIN users u ON b.user_id = u.id 
             LEFT JOIN chat_rooms r ON b.room_id = r.id 
             LEFT JOIN users admin ON b.banned_by = admin.id";
             
    if ($room_id) {
        $query .= " WHERE b.room_id = ?";
        $params[] = $room_id;
    } elseif ($user_id) {
        $query .= " WHERE b.user_id = ?";
        $params[] = $user_id;
    } else {
        $query .= " WHERE 1=1";
    }
    
    $query .= " ORDER BY b.banned_at DESC";
} elseif ($filter === 'moderators') {
    // Moderators
    $query = "SELECT u.id, u.username, u.email, u.created_at as user_created_at, 
             m.room_id, m.assigned_at, 
             r.name as room_name, 
             admin.username as assigned_by_name 
             FROM chat_room_moderators m 
             JOIN users u ON m.user_id = u.id 
             JOIN chat_rooms r ON m.room_id = r.id 
             LEFT JOIN users admin ON m.assigned_by = admin.id";
             
    if ($room_id) {
        $query .= " WHERE m.room_id = ?";
        $params[] = $room_id;
    } else {
        $query .= " WHERE 1=1";
    }
    
    $query .= " ORDER BY m.assigned_at DESC";
} else {
    // All chat users
    $query = "SELECT u.id, u.username, u.email, u.created_at as user_created_at, 
             COUNT(DISTINCT crm.room_id) as room_count, 
             MAX(crm.last_seen) as last_active, 
             SUM(CASE WHEN crm.is_online = 1 THEN 1 ELSE 0 END) as online_count, 
             (SELECT COUNT(*) FROM chat_messages WHERE user_id = u.id) as message_count, 
             (SELECT COUNT(*) FROM chat_banned_users WHERE user_id = u.id) as ban_count 
             FROM users u 
             LEFT JOIN chat_room_members crm ON u.id = crm.user_id";
             
    if ($room_id) {
        $query .= " WHERE crm.room_id = ?";
        $params[] = $room_id;
    } else {
        $query .= " WHERE EXISTS (SELECT 1 FROM chat_room_members WHERE user_id = u.id)";
    }
    
    $query .= " GROUP BY u.id ORDER BY last_active DESC";
}

// Fetch users
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $users = [];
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
    <h1 class="mt-4">Chat Users Management</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="chat-management.php">Chat Management</a></li>
        <li class="breadcrumb-item active">Users</li>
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
            Filter Users
        </div>
        <div class="card-body">
            <form method="get" action="" class="row g-3">
                <div class="col-md-4">
                    <label for="filter" class="form-label">User Type</label>
                    <select class="form-select" id="filter" name="filter">
                        <option value="" <?php echo $filter === '' ? 'selected' : ''; ?>>All Chat Users</option>
                        <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Join Requests</option>
                        <option value="banned" <?php echo $filter === 'banned' ? 'selected' : ''; ?>>Banned Users</option>
                        <option value="moderators" <?php echo $filter === 'moderators' ? 'selected' : ''; ?>>Moderators</option>
                    </select>
                </div>
                <div class="col-md-4">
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
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-1"></i> Apply Filters
                    </button>
                    <a href="chat-users.php" class="btn btn-secondary">
                        <i class="fas fa-redo me-1"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Users List -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-users me-1"></i>
            <?php 
            switch ($filter) {
                case 'pending':
                    echo 'Pending Join Requests';
                    break;
                case 'banned':
                    echo 'Banned Users';
                    break;
                case 'moderators':
                    echo 'Chat Moderators';
                    break;
                default:
                    echo 'Chat Users';
            }
            ?>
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
            <?php if (empty($users)): ?>
                <p class="text-muted">No users found matching your criteria</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="usersTable">
                        <thead>
                            <tr>
                                <?php if ($filter === 'pending'): ?>
                                    <th>User</th>
                                    <th>Room</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                <?php elseif ($filter === 'banned'): ?>
                                    <th>User</th>
                                    <th>Room</th>
                                    <th>Reason</th>
                                    <th>Banned By</th>
                                    <th>Banned On</th>
                                    <th>Expires</th>
                                    <th>Actions</th>
                                <?php elseif ($filter === 'moderators'): ?>
                                    <th>User</th>
                                    <th>Room</th>
                                    <th>Assigned By</th>
                                    <th>Assigned On</th>
                                    <th>Actions</th>
                                <?php else: ?>
                                    <th>User</th>
                                    <th>Rooms</th>
                                    <th>Messages</th>
                                    <th>Status</th>
                                    <th>Last Active</th>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <?php if ($filter === 'pending'): ?>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['room_name']); ?></td>
                                        <td><?php echo date('M j, Y g:i a', strtotime($user['joined_at'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="chat-users.php?action=approve&id=<?php echo $user['id']; ?>&room_id=<?php echo $user['room_id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Approve this join request?');">
                                                    <i class="fas fa-check me-1"></i> Approve
                                                </a>
                                                <a href="chat-users.php?action=reject&id=<?php echo $user['id']; ?>&room_id=<?php echo $user['room_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this join request?');">
                                                    <i class="fas fa-times me-1"></i> Reject
                                                </a>
                                            </div>
                                        </td>
                                    <?php elseif ($filter === 'banned'): ?>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($user['room_id']): ?>
                                                <?php echo htmlspecialchars($user['room_name']); ?>
                                            <?php else: ?>
                                                <span class="badge bg-danger">All Rooms</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['reason']); ?></td>
                                        <td><?php echo htmlspecialchars($user['banned_by_name'] ?? 'System'); ?></td>
                                        <td><?php echo date('M j, Y g:i a', strtotime($user['banned_at'])); ?></td>
                                        <td>
                                            <?php if ($user['expires_at']): ?>
                                                <?php echo date('M j, Y g:i a', strtotime($user['expires_at'])); ?>
                                                <?php if (strtotime($user['expires_at']) < time()): ?>
                                                    <span class="badge bg-secondary">Expired</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Permanent</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="chat-users.php?action=unban&id=<?php echo $user['id']; ?>&room_id=<?php echo $user['room_id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Unban this user?');">
                                                <i class="fas fa-unlock me-1"></i> Unban
                                            </a>
                                        </td>
                                    <?php elseif ($filter === 'moderators'): ?>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['room_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['assigned_by_name'] ?? 'System'); ?></td>
                                        <td><?php echo date('M j, Y g:i a', strtotime($user['assigned_at'])); ?></td>
                                        <td>
                                            <a href="chat-users.php?action=remove_mod&id=<?php echo $user['id']; ?>&room_id=<?php echo $user['room_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove moderator status from this user?');">
                                                <i class="fas fa-user-minus me-1"></i> Remove Mod
                                            </a>
                                        </td>
                                    <?php else: ?>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $user['room_count']; ?> rooms</span>
                                        </td>
                                        <td><?php echo number_format($user['message_count']); ?></td>
                                        <td>
                                            <?php if ($user['ban_count'] > 0): ?>
                                                <span class="badge bg-danger">Banned</span>
                                            <?php elseif ($user['online_count'] > 0): ?>
                                                <span class="badge bg-success">Online</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Offline</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['last_active']): ?>
                                                <?php echo date('M j, Y g:i a', strtotime($user['last_active'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?php echo $user['id']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?php echo $user['id']; ?>">
                                                    <?php if ($room_id): ?>
                                                        <li><a class="dropdown-item" href="chat-users.php?action=make_mod&id=<?php echo $user['id']; ?>&room_id=<?php echo $room_id; ?>" onclick="return confirm('Make this user a moderator?');"><i class="fas fa-user-shield me-1"></i> Make Moderator</a></li>
                                                        <li><a class="dropdown-item" href="chat-users.php?action=ban&id=<?php echo $user['id']; ?>&room_id=<?php echo $room_id; ?>&duration=7" onclick="return confirm('Ban this user from the room for 7 days?');"><i class="fas fa-ban me-1"></i> Ban from Room (7 days)</a></li>
                                                        <li><a class="dropdown-item" href="chat-users.php?action=ban&id=<?php echo $user['id']; ?>&room_id=<?php echo $room_id; ?>" onclick="return confirm('Ban this user from the room permanently?');"><i class="fas fa-ban me-1"></i> Ban from Room (Permanent)</a></li>
                                                    <?php else: ?>
                                                        <li><a class="dropdown-item" href="chat-messages.php?user_id=<?php echo $user['id']; ?>"><i class="fas fa-comments me-1"></i> View Messages</a></li>
                                                        <li><a class="dropdown-item" href="chat-users.php?action=ban&id=<?php echo $user['id']; ?>&duration=7" onclick="return confirm('Ban this user from all chat rooms for 7 days?');"><i class="fas fa-ban me-1"></i> Ban from All Chats (7 days)</a></li>
                                                        <li><a class="dropdown-item" href="chat-users.php?action=ban&id=<?php echo $user['id']; ?>" onclick="return confirm('Ban this user from all chat rooms permanently?');"><i class="fas fa-ban me-1"></i> Ban from All Chats (Permanent)</a></li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </td>
                                    <?php endif; ?>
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
        if (document.getElementById('usersTable')) {
            new DataTable('#usersTable', {
                pageLength: 25
            });
        }
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
