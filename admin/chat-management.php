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
$page_title = "Chat Management | Admin Dashboard";
$active_page = 'chat-management';

// Get statistics
try {
    // Total rooms
    $stmt = $pdo->query("SELECT COUNT(*) FROM chat_rooms");
    $total_rooms = $stmt->fetchColumn();
    
    // Total messages
    $stmt = $pdo->query("SELECT COUNT(*) FROM chat_messages");
    $total_messages = $stmt->fetchColumn();
    
    // Total users in chat rooms
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM chat_room_members");
    $total_chat_users = $stmt->fetchColumn();
    
    // Flagged messages
    $stmt = $pdo->query("SELECT COUNT(*) FROM chat_flagged_messages WHERE status = 'pending'");
    $pending_flags = $stmt->fetchColumn();
    
    // Check if user_room_memberships table exists (this is the correct table name based on previous fixes)
    $membershipTableExists = $pdo->query("SHOW TABLES LIKE 'user_room_memberships'")->rowCount() > 0;
    
    if ($membershipTableExists) {
        // Get the column names to ensure we use the right column for status
        $columnsStmt = $pdo->query("SHOW COLUMNS FROM user_room_memberships");
        $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Check if role or status column exists (we've seen both used in the codebase)
        if (in_array('status', $columns)) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM user_room_memberships WHERE status = 'pending'");
        } elseif (in_array('role', $columns)) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM user_room_memberships WHERE role = 'pending'");
        } else {
            // No appropriate column found
            $pending_requests = 0;
        }
        
        if (isset($stmt)) {
            $pending_requests = $stmt->fetchColumn();
        }
    } else {
        // Table doesn't exist
        $pending_requests = 0;
    }
    
    // Recent activity
    $stmt = $pdo->query("SELECT m.id, m.message, m.created_at, u.username, r.name as room_name 
                        FROM chat_messages m 
                        JOIN users u ON m.user_id = u.id 
                        JOIN chat_rooms r ON m.room_id = r.id 
                        ORDER BY m.created_at DESC LIMIT 5");
    $recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if chat_moderation_logs table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'chat_moderation_logs'")->rowCount() > 0;
    
    if ($tableExists) {
        // Get the column names from the table to ensure we only query existing columns
        $columnsStmt = $pdo->query("SHOW COLUMNS FROM chat_moderation_logs");
        $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Check if the necessary columns exist
        $hasPerformedBy = in_array('performed_by', $columns);
        $hasPerformedAt = in_array('performed_at', $columns);
        
        if ($hasPerformedBy && $hasPerformedAt) {
            // If all required columns exist, use the original query
            $stmt = $pdo->query("SELECT l.*, u.username as moderator_name 
                                FROM chat_moderation_logs l 
                                LEFT JOIN users u ON l.performed_by = u.id 
                                ORDER BY l.performed_at DESC LIMIT 5");
        } else {
            // Use a simplified query that doesn't depend on specific columns
            $stmt = $pdo->query("SELECT l.* FROM chat_moderation_logs l ORDER BY l.id DESC LIMIT 5");
        }
        $recent_actions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Table doesn't exist, set empty array
        $recent_actions = [];
    }
    
} catch (PDOException $e) {
    // Handle database errors
    $error = "Database error: " . $e->getMessage();
    
    // Set default values
    $total_rooms = 0;
    $total_messages = 0;
    $total_chat_users = 0;
    $pending_flags = 0;
    $pending_requests = 0;
    $recent_messages = [];
    $recent_actions = [];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Chat Management Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Chat Management</li>
    </ol>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Management Links -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-tools me-1"></i>
                    Chat Management Tools
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="chat-rooms.php" class="btn btn-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-4">
                                <i class="fas fa-comments fa-3x mb-3"></i>
                                <span>Chat Rooms</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-messages.php" class="btn btn-success w-100 h-100 d-flex flex-column justify-content-center align-items-center p-4">
                                <i class="fas fa-comment-dots fa-3x mb-3"></i>
                                <span>Messages</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-users.php" class="btn btn-info w-100 h-100 d-flex flex-column justify-content-center align-items-center p-4">
                                <i class="fas fa-users fa-3x mb-3"></i>
                                <span>User Management</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-banned-words.php" class="btn btn-danger w-100 h-100 d-flex flex-column justify-content-center align-items-center p-4">
                                <i class="fas fa-ban fa-3x mb-3"></i>
                                <span>Banned Words</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-logs.php" class="btn btn-secondary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-4">
                                <i class="fas fa-history fa-3x mb-3"></i>
                                <span>Moderation Logs</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small">Total Chat Rooms</div>
                            <div class="h3"><?php echo number_format($total_rooms); ?></div>
                        </div>
                        <div>
                            <i class="fas fa-comments fa-2x"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="chat-rooms.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small">Total Messages</div>
                            <div class="h3"><?php echo number_format($total_messages); ?></div>
                        </div>
                        <div>
                            <i class="fas fa-comment-dots fa-2x"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="chat-messages.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small">Pending Flags</div>
                            <div class="h3"><?php echo number_format($pending_flags); ?></div>
                        </div>
                        <div>
                            <i class="fas fa-flag fa-2x"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="chat-messages.php?filter=flagged">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-danger text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small">Pending Join Requests</div>
                            <div class="h3"><?php echo number_format($pending_requests); ?></div>
                        </div>
                        <div>
                            <i class="fas fa-user-plus fa-2x"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="chat-users.php?filter=pending">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt me-1"></i>
                    Quick Actions
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="chat-rooms.php?action=add" class="btn btn-primary w-100">
                                <i class="fas fa-plus-circle me-2"></i> Create New Room
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-messages.php?filter=flagged" class="btn btn-warning w-100">
                                <i class="fas fa-flag me-2"></i> Review Flagged Messages
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-users.php?filter=pending" class="btn btn-info w-100">
                                <i class="fas fa-user-check me-2"></i> Approve Join Requests
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="chat-banned-words.php" class="btn btn-danger w-100">
                                <i class="fas fa-ban me-2"></i> Manage Banned Words
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="row">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-comment-alt me-1"></i>
                    Recent Messages
                </div>
                <div class="card-body">
                    <?php if (empty($recent_messages)): ?>
                        <p class="text-muted">No recent messages</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Room</th>
                                        <th>Message</th>
                                        <th>Time</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_messages as $message): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($message['username']); ?></td>
                                            <td><?php echo htmlspecialchars($message['room_name']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($message['message'], 0, 50)) . (strlen($message['message']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo date('M j, g:i a', strtotime($message['created_at'])); ?></td>
                                            <td>
                                                <a href="chat-messages.php?action=view&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="chat-messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-2">
                            <a href="chat-messages.php" class="btn btn-sm btn-primary">View All Messages</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-history me-1"></i>
                    Recent Moderation Actions
                </div>
                <div class="card-body">
                    <?php if (empty($recent_actions)): ?>
                        <p class="text-muted">No recent moderation actions</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Moderator</th>
                                        <th>Details</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_actions as $action): ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                switch ($action['action']) {
                                                    case 'ban_user':
                                                        echo '<span class="badge bg-danger">Ban User</span>';
                                                        break;
                                                    case 'unban_user':
                                                        echo '<span class="badge bg-success">Unban User</span>';
                                                        break;
                                                    case 'delete_message':
                                                        echo '<span class="badge bg-warning">Delete Message</span>';
                                                        break;
                                                    case 'add_moderator':
                                                        echo '<span class="badge bg-primary">Add Moderator</span>';
                                                        break;
                                                    case 'remove_moderator':
                                                        echo '<span class="badge bg-secondary">Remove Moderator</span>';
                                                        break;
                                                    case 'flag_message':
                                                        echo '<span class="badge bg-info">Flag Message</span>';
                                                        break;
                                                    case 'review_message':
                                                        echo '<span class="badge bg-dark">Review Message</span>';
                                                        break;
                                                    default:
                                                        echo '<span class="badge bg-secondary">Other</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($action['moderator_name'] ?? 'System'); ?></td>
                                            <td><?php echo htmlspecialchars(substr($action['details'], 0, 50)) . (strlen($action['details']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo date('M j, g:i a', strtotime($action['performed_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-2">
                            <a href="chat-logs.php" class="btn btn-sm btn-primary">View All Logs</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
