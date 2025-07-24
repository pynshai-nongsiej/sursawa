<?php
require_once __DIR__ . '/../db/config.php';
requireAuth();

// Get database connection using PDO
$database = Database::getInstance();
$pdo = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create':
                    $title = $_POST['title'] ?? '';
                    $message = $_POST['message'] ?? '';
                    $news_id = !empty($_POST['news_id']) ? (int)$_POST['news_id'] : null;
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    $is_sticky = isset($_POST['is_sticky']) ? 1 : 0;
                    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
                    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
                    
                    $query = "INSERT INTO news_notifications 
                             (title, message, news_id, is_active, is_sticky, start_date, end_date) 
                             VALUES (:title, :message, :news_id, :is_active, :is_sticky, :start_date, :end_date)";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([
                        ':title' => $title,
                        ':message' => $message,
                        ':news_id' => $news_id,
                        ':is_active' => $is_active,
                        ':is_sticky' => $is_sticky,
                        ':start_date' => $start_date,
                        ':end_date' => $end_date
                    ]);
                    
                    $_SESSION['success'] = 'Notification created successfully';
                    break;
                    
                case 'update':
                    $id = (int)$_POST['id'];
                    $title = $_POST['title'] ?? '';
                    $message = $_POST['message'] ?? '';
                    $news_id = !empty($_POST['news_id']) ? (int)$_POST['news_id'] : null;
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    $is_sticky = isset($_POST['is_sticky']) ? 1 : 0;
                    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
                    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
                    
                    $query = "UPDATE news_notifications 
                             SET title = :title, message = :message, news_id = :news_id, 
                                 is_active = :is_active, is_sticky = :is_sticky, 
                                 start_date = :start_date, end_date = :end_date
                             WHERE id = :id";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([
                        ':title' => $title,
                        ':message' => $message,
                        ':news_id' => $news_id,
                        ':is_active' => $is_active,
                        ':is_sticky' => $is_sticky,
                        ':start_date' => $start_date,
                        ':end_date' => $end_date,
                        ':id' => $id
                    ]);
                    
                    $_SESSION['success'] = 'Notification updated successfully';
                    break;
                    
                case 'delete':
                    $id = (int)$_POST['id'];
                    $query = "DELETE FROM news_notifications WHERE id = :id";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([':id' => $id]);
                    
                    $_SESSION['success'] = 'Notification deleted successfully';
                    break;
            }
            
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Database error: ' . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

try {
    // Get all notifications
    $query = "SELECT * FROM news_notifications ORDER BY created_at DESC";
    $stmt = $pdo->query($query);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get news for dropdown
    $query = "SELECT id, title FROM news ORDER BY created_at DESC";
    $stmt = $pdo->query($query);
    $newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Handle database errors
    $notifications = [];
    $newsList = [];
    $_SESSION['error'] = 'Failed to load data: ' . $e->getMessage();
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Manage News Notifications</h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-bell me-1"></i>
            Create New Notification
        </div>
        <div class="card-body">
            <form method="POST" id="notificationForm">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="editId">
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="col-md-6">
                        <label for="news_id" class="form-label">Link to News (Optional)</label>
                        <select class="form-select" id="news_id" name="news_id">
                            <option value="">-- Select News --</option>
                            <?php foreach ($newsList as $news): ?>
                                <option value="<?= $news['id'] ?>"><?= htmlspecialchars($news['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="message" class="form-label">Message</label>
                    <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_sticky" name="is_sticky" value="1">
                            <label class="form-check-label" for="is_sticky">Sticky</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="datetime-local" class="form-control" id="start_date" name="start_date">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date (Optional)</label>
                        <input type="datetime-local" class="form-control" id="end_date" name="end_date">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Save Notification</button>
                <button type="button" class="btn btn-secondary" id="cancelEdit" style="display: none;">Cancel</button>
            </form>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table me-1"></i>
            All Notifications
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="notificationsTable">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notifications as $notification): ?>
                            <tr>
                                <td><?= htmlspecialchars($notification['title']) ?></td>
                                <td><?= nl2br(htmlspecialchars(substr($notification['message'], 0, 100) . (strlen($notification['message']) > 100 ? '...' : ''))) ?></td>
                                <td>
                                    <?php if ($notification['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                    <?php if ($notification['is_sticky']): ?>
                                        <span class="badge bg-info">Sticky</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary edit-notification" 
                                            data-id="<?= $notification['id'] ?>"
                                            data-title="<?= htmlspecialchars($notification['title']) ?>"
                                            data-message="<?= htmlspecialchars($notification['message']) ?>"
                                            data-news-id="<?= $notification['news_id'] ?>"
                                            data-is-active="<?= $notification['is_active'] ?>"
                                            data-is-sticky="<?= $notification['is_sticky'] ?>"
                                            data-start-date="<?= $notification['start_date'] ? date('Y-m-d\TH:i', strtotime($notification['start_date'])) : '' ?>"
                                            data-end-date="<?= $notification['end_date'] ? date('Y-m-d\TH:i', strtotime($notification['end_date'])) : '' ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $notification['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle edit button click
    document.querySelectorAll('.edit-notification').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const title = this.dataset.title;
            const message = this.dataset.message;
            const newsId = this.dataset.newsId;
            const isActive = this.dataset.isActive === '1';
            const isSticky = this.dataset.isSticky === '1';
            const startDate = this.dataset.startDate;
            const endDate = this.dataset.endDate;
            
            // Set form values
            document.querySelector('input[name="action"]').value = 'update';
            document.getElementById('editId').value = id;
            document.getElementById('title').value = title;
            document.getElementById('message').value = message;
            document.getElementById('news_id').value = newsId || '';
            document.getElementById('is_active').checked = isActive;
            document.getElementById('is_sticky').checked = isSticky;
            document.getElementById('start_date').value = startDate;
            document.getElementById('end_date').value = endDate;
            
            // Scroll to form
            document.getElementById('notificationForm').scrollIntoView({ behavior: 'smooth' });
            
            // Show cancel button
            document.getElementById('cancelEdit').style.display = 'inline-block';
        });
    });
    
    // Handle cancel edit
    document.getElementById('cancelEdit').addEventListener('click', function() {
        document.querySelector('input[name="action"]').value = 'create';
        document.getElementById('editId').value = '';
        document.getElementById('notificationForm').reset();
        this.style.display = 'none';
    });
    
    // Initialize DataTable
    if (document.getElementById('notificationsTable')) {
        new DataTable('#notificationsTable', {
            responsive: true,
            order: [[3, 'desc']] // Sort by created_at desc by default
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
