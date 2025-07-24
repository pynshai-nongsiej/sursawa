<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/NotificationManager.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

$notificationManager = new NotificationManager($pdo);

// Handle notification deletion
if (isset($_POST['delete_notification'])) {
    $notificationId = (int)$_POST['notification_id'];
    if ($notificationManager->deleteNotification($notificationId)) {
        $_SESSION['success_message'] = 'Notification deleted successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to delete notification.';
    }
    header('Location: notifications.php');
    exit();
}

// Get all notifications
$notifications = $notificationManager->getAllNotifications();
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Notifications Management</h1>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['success_message']) ?>
            <?php unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($_SESSION['error_message']) ?>
            <?php unset($_SESSION['error_message']); ?>
        </div>
    <?php; endif; ?>
    
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-bell me-1"></i> All Notifications</span>
                <a href="add_notification.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add New Notification
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="notificationsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($notifications)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No notifications found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                                <tr>
                                    <td><?= htmlspecialchars($notification['id']) ?></td>
                                    <td><?= htmlspecialchars($notification['title']) ?></td>
                                    <td>
                                        <?php if ($notification['news_id']): ?>
                                            <span class="badge bg-info">News</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">General</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($notification['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $notification['start_date'] ? date('M d, Y', strtotime($notification['start_date'])) : 'N/A' ?></td>
                                    <td><?= $notification['end_date'] ? date('M d, Y', strtotime($notification['end_date'])) : 'N/A' ?></td>
                                    <td>
                                        <a href="edit_notification.php?id=<?= $notification['id'] ?>" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notification?');">
                                            <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                                            <button type="submit" name="delete_notification" class="btn btn-sm btn-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- DataTables Script -->
<script>
    $(document).ready(function() {
        $('#notificationsTable').DataTable({
            order: [[0, 'desc']], // Sort by ID descending
            responsive: true,
            columnDefs: [
                { orderable: false, targets: [6] } // Disable sorting on actions column
            ]
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
