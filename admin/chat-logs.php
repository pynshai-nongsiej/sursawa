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
$page_title = "Chat Moderation Logs | Admin Dashboard";
$active_page = 'chat-management';

// Initialize variables
$error_message = '';
$action_type = $_GET['action_type'] ?? '';
$room_id = $_GET['room_id'] ?? null;
$user_id = $_GET['user_id'] ?? null;
$moderator_id = $_GET['moderator_id'] ?? null;
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query based on filters
$params = [];
$query = "SELECT l.*, 
         u1.username as moderator_name, 
         u2.username as target_user_name, 
         r.name as room_name 
         FROM chat_moderation_logs l 
         LEFT JOIN users u1 ON l.performed_by = u1.id 
         LEFT JOIN users u2 ON l.target_user_id = u2.id 
         LEFT JOIN chat_rooms r ON l.target_room_id = r.id";

$where_clauses = [];

// Apply filters
if ($action_type) {
    $where_clauses[] = "l.action = ?";
    $params[] = $action_type;
}

if ($room_id) {
    $where_clauses[] = "l.target_room_id = ?";
    $params[] = $room_id;
}

if ($user_id) {
    $where_clauses[] = "l.target_user_id = ?";
    $params[] = $user_id;
}

if ($moderator_id) {
    $where_clauses[] = "l.performed_by = ?";
    $params[] = $moderator_id;
}

if ($date_from) {
    $where_clauses[] = "l.performed_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if ($date_to) {
    $where_clauses[] = "l.performed_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

// Use created_at as a fallback if performed_at is causing issues
$query .= " ORDER BY l.created_at DESC LIMIT 1000";

// Fetch logs
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $logs = [];
}

// Get rooms for filter dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM chat_rooms ORDER BY name");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $rooms = [];
}

// Get moderators for filter dropdown
try {
    $stmt = $pdo->query("SELECT DISTINCT u.id, u.username 
                        FROM chat_moderation_logs l 
                        JOIN users u ON l.performed_by = u.id 
                        ORDER BY u.username");
    $moderators = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $moderators = [];
}

// Get action types for filter dropdown
try {
    $stmt = $pdo->query("SELECT DISTINCT action FROM chat_moderation_logs ORDER BY action");
    $action_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $action_types = [];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Chat Moderation Logs</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="chat-management.php">Chat Management</a></li>
        <li class="breadcrumb-item active">Moderation Logs</li>
    </ol>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-1"></i>
            Filter Logs
        </div>
        <div class="card-body">
            <form method="get" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="action_type" class="form-label">Action Type</label>
                    <select class="form-select" id="action_type" name="action_type">
                        <option value="">All Actions</option>
                        <?php foreach ($action_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo $action_type === $type ? 'selected' : ''; ?>>
                                <?php echo ucwords(str_replace('_', ' ', $type)); ?>
                            </option>
                        <?php endforeach; ?>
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
                    <label for="moderator_id" class="form-label">Moderator</label>
                    <select class="form-select" id="moderator_id" name="moderator_id">
                        <option value="">All Moderators</option>
                        <?php foreach ($moderators as $mod): ?>
                            <option value="<?php echo $mod['id']; ?>" <?php echo $moderator_id == $mod['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($mod['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="user_id" class="form-label">Target User ID</label>
                    <input type="text" class="form-control" id="user_id" name="user_id" value="<?php echo htmlspecialchars($user_id ?? ''); ?>" placeholder="Filter by user ID">
                </div>
                <div class="col-md-3">
                    <label for="date_from" class="form-label">Date From</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label">Date To</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-1"></i> Apply Filters
                    </button>
                    <a href="chat-logs.php" class="btn btn-secondary me-2">
                        <i class="fas fa-redo me-1"></i> Reset
                    </a>
                    <button type="button" class="btn btn-success" id="exportButton">
                        <i class="fas fa-file-export me-1"></i> Export to CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Logs List -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-history me-1"></i>
            Moderation Logs
            <?php if ($action_type): ?>
                <span class="badge bg-info ms-2"><?php echo ucwords(str_replace('_', ' ', $action_type)); ?></span>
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
                <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($room_name); ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($logs)): ?>
                <p class="text-muted">No logs found matching your criteria</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="logsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Action</th>
                                <th>Moderator</th>
                                <th>Target User</th>
                                <th>Target Room</th>
                                <th>Details</th>
                                <th>Date/Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo $log['id']; ?></td>
                                    <td>
                                        <?php 
                                        switch ($log['action']) {
                                            case 'ban_user':
                                                echo '<span class="badge bg-danger">Ban User</span>';
                                                break;
                                            case 'unban_user':
                                                echo '<span class="badge bg-success">Unban User</span>';
                                                break;
                                            case 'delete_message':
                                                echo '<span class="badge bg-warning text-dark">Delete Message</span>';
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
                                            case 'add_banned_word':
                                                echo '<span class="badge bg-danger">Add Banned Word</span>';
                                                break;
                                            case 'remove_banned_word':
                                                echo '<span class="badge bg-success">Remove Banned Word</span>';
                                                break;
                                            case 'approve_join':
                                                echo '<span class="badge bg-success">Approve Join</span>';
                                                break;
                                            case 'reject_join':
                                                echo '<span class="badge bg-danger">Reject Join</span>';
                                                break;
                                            default:
                                                echo '<span class="badge bg-secondary">' . ucwords(str_replace('_', ' ', $log['action'])) . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($log['performed_by']): ?>
                                            <a href="chat-logs.php?moderator_id=<?php echo $log['performed_by']; ?>">
                                                <?php echo htmlspecialchars($log['moderator_name'] ?? 'Unknown'); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['target_user_id']): ?>
                                            <a href="chat-logs.php?user_id=<?php echo $log['target_user_id']; ?>">
                                                <?php echo htmlspecialchars($log['target_user_name'] ?? 'User #' . $log['target_user_id']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['target_room_id']): ?>
                                            <a href="chat-logs.php?room_id=<?php echo $log['target_room_id']; ?>">
                                                <?php echo htmlspecialchars($log['room_name'] ?? 'Room #' . $log['target_room_id']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['details']); ?></td>
                                    <td><?php echo date('M j, Y g:i:s a', strtotime($log['performed_at'])); ?></td>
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
        let table;
        if (document.getElementById('logsTable')) {
            table = new DataTable('#logsTable', {
                order: [[6, 'desc']],
                pageLength: 25
            });
        }
        
        // Export to CSV
        document.getElementById('exportButton').addEventListener('click', function() {
            if (!table) return;
            
            // Get visible data
            const data = [];
            const headers = [];
            
            // Get headers
            document.querySelectorAll('#logsTable thead th').forEach(th => {
                headers.push(th.textContent.trim());
            });
            data.push(headers);
            
            // Get visible rows
            const rows = table.rows({ search: 'applied' }).data();
            for (let i = 0; i < rows.length; i++) {
                const rowData = [];
                for (let j = 0; j < headers.length; j++) {
                    // Create a temporary div to parse HTML and get text content
                    const div = document.createElement('div');
                    div.innerHTML = rows[i][j];
                    rowData.push(div.textContent.trim());
                }
                data.push(rowData);
            }
            
            // Convert to CSV
            let csv = '';
            data.forEach(row => {
                csv += row.map(cell => `"${cell.replace(/"/g, '""')}"`).join(',') + '\n';
            });
            
            // Download file
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.setAttribute('href', url);
            link.setAttribute('download', 'moderation_logs_' + new Date().toISOString().slice(0, 10) + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
