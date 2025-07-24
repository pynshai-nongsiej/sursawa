<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Include header
include 'includes/header.php';

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'clear_logs') {
        // Clear activity logs
        try {
            // Only allow admins to clear logs
            if ($_SESSION['role'] !== 'admin') {
                throw new Exception("You do not have permission to clear logs");
            }
            
            $pdo->exec("DELETE FROM activity_log");
            
            $successMessage = "Activity logs cleared successfully!";
        } catch (Exception $e) {
            $errorMessage = "Error clearing logs: " . $e->getMessage();
        }
    }
}

// Get activity logs with user details
try {
    // Check if filter is applied
    $filter = isset($_GET['filter']) ? $_GET['filter'] : '';
    $filterSql = '';
    
    if ($filter === 'create') {
        $filterSql = "WHERE action = 'create'";
    } elseif ($filter === 'update') {
        $filterSql = "WHERE action = 'update'";
    } elseif ($filter === 'delete') {
        $filterSql = "WHERE action = 'delete'";
    } elseif ($filter === 'login') {
        $filterSql = "WHERE action = 'login'";
    }
    
    $logs = $pdo->query("SELECT al.*, u.username 
                        FROM activity_log al
                        LEFT JOIN users u ON al.user_id = u.id
                        $filterSql
                        ORDER BY al.created_at DESC
                        LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error fetching activity logs: " . $e->getMessage();
    $logs = [];
}
?>

<!-- Activity Log Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Activity Log</h1>
        <div>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#clearLogsModal">
                <i class="fas fa-trash me-2"></i> Clear Logs
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-primary" id="refreshLogsBtn">
                <i class="fas fa-sync-alt me-2"></i> Refresh
            </button>
        </div>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $successMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Filter Buttons -->
    <div class="mb-4">
        <div class="btn-group">
            <a href="activity_log.php" class="btn btn-outline-primary <?php echo $filter === '' ? 'active' : ''; ?>">All</a>
            <a href="activity_log.php?filter=create" class="btn btn-outline-success <?php echo $filter === 'create' ? 'active' : ''; ?>">Create</a>
            <a href="activity_log.php?filter=update" class="btn btn-outline-info <?php echo $filter === 'update' ? 'active' : ''; ?>">Update</a>
            <a href="activity_log.php?filter=delete" class="btn btn-outline-danger <?php echo $filter === 'delete' ? 'active' : ''; ?>">Delete</a>
            <a href="activity_log.php?filter=login" class="btn btn-outline-secondary <?php echo $filter === 'login' ? 'active' : ''; ?>">Login</a>
        </div>
    </div>
    
    <!-- Activity Log Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="activityTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity Type</th>
                            <th>Entity ID</th>
                            <th>Details</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo $log['id']; ?></td>
                            <td><?php echo htmlspecialchars($log['username'] ?? 'Unknown'); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $log['action'] === 'create' ? 'success' : 
                                        ($log['action'] === 'update' ? 'info' : 
                                            ($log['action'] === 'delete' ? 'danger' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($log['action']); ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst($log['entity_type']); ?></td>
                            <td><?php echo $log['entity_id']; ?></td>
                            <td><?php echo htmlspecialchars($log['details']); ?></td>
                            <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No activity logs found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Clear Logs Modal -->
<div class="modal fade" id="clearLogsModal" tabindex="-1" aria-labelledby="clearLogsModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="clearLogsModalLabel">Clear Activity Logs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to clear all activity logs?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="action" value="clear_logs">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Clear All Logs</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for handling refresh -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#activityTable').DataTable({
        "order": [[0, "desc"]]
    });
    
    // Handle Refresh button
    document.getElementById('refreshLogsBtn').addEventListener('click', function() {
        window.location.reload();
    });
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
