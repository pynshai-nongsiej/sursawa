<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/NotificationManager.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

$notificationManager = new NotificationManager($pdo);
$error = '';
$success = '';

// Get notification ID from URL
$notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch notification data
$notification = $notificationManager->getNotificationById($notificationId);

if (!$notification) {
    $_SESSION['error_message'] = 'Notification not found.';
    header('Location: notifications.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isSticky = isset($_POST['is_sticky']) ? 1 : 0;
    $newsId = !empty($_POST['news_id']) ? (int)$_POST['news_id'] : null;
    $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    
    // Basic validation
    if (empty($title) || empty($message)) {
        $error = 'Title and message are required.';
    } else {
        // Update notification
        $result = $notificationManager->updateNotification($notificationId, [
            'title' => $title,
            'message' => $message,
            'is_active' => $isActive,
            'is_sticky' => $isSticky,
            'news_id' => $newsId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Notification updated successfully.';
            header('Location: notifications.php');
            exit();
        } else {
            $error = 'Failed to update notification. Please try again.';
        }
    }
}

// Get all news articles for the dropdown
$newsArticles = [];
try {
    $stmt = $pdo->query("SELECT id, title FROM news ORDER BY created_at DESC");
    $newsArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Error loading news articles: ' . $e->getMessage();
}
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Notification</h1>
    
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="notifications.php">Notifications</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit #<?= $notification['id'] ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-edit me-1"></i>
                    Edit Notification
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required 
                                   value="<?= htmlspecialchars($_POST['title'] ?? $notification['title']) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="5" required><?= 
                                htmlspecialchars($_POST['message'] ?? $notification['message']) ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="news_id" class="form-label">Link to News Article (Optional)</label>
                                    <select class="form-select" id="news_id" name="news_id">
                                        <option value="">-- Select News Article --</option>
                                        <?php foreach ($newsArticles as $article): ?>
                                            <option value="<?= $article['id'] ?>" 
                                                <?= ((isset($_POST['news_id']) && $_POST['news_id'] == $article['id']) || 
                                                    (!isset($_POST['news_id']) && $notification['news_id'] == $article['id'])) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($article['title']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Options</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" 
                                               <?= (isset($_POST['is_active']) && $_POST['is_active']) || 
                                                  (!isset($_POST['is_active']) && $notification['is_active']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_active">
                                            Active
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_sticky" name="is_sticky" value="1"
                                               <?= (isset($_POST['is_sticky']) && $_POST['is_sticky']) || 
                                                  (!isset($_POST['is_sticky']) && $notification['is_sticky']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_sticky">
                                            Sticky (shows at the top)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Start Date (Optional)</label>
                                    <?php 
                                        $startDateValue = $_POST['start_date'] ?? ($notification['start_date'] ? 
                                            date('Y-m-d\TH:i', strtotime($notification['start_date'])) : '');
                                    ?>
                                    <input type="datetime-local" class="form-control" id="start_date" name="start_date"
                                           value="<?= htmlspecialchars($startDateValue) ?>">
                                    <div class="form-text">Leave empty to show immediately</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date (Optional)</label>
                                    <?php 
                                        $endDateValue = $_POST['end_date'] ?? ($notification['end_date'] ? 
                                            date('Y-m-d\TH:i', strtotime($notification['end_date'])) : '');
                                    ?>
                                    <input type="datetime-local" class="form-control" id="end_date" name="end_date"
                                           value="<?= htmlspecialchars($endDateValue) ?>">
                                    <div class="form-text">Leave empty to show indefinitely</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="notifications.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                            <div>
                                <a href="notifications.php?delete=<?= $notification['id'] ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this notification?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Notification
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle me-1"></i>
                    Notification Details
                </div>
                <div class="card-body">
                    <h6>Created</h6>
                    <p><?= date('M d, Y h:i A', strtotime($notification['created_at'])) ?></p>
                    
                    <h6 class="mt-3">Last Updated</h6>
                    <p><?= $notification['updated_at'] ? date('M d, Y h:i A', strtotime($notification['updated_at'])) : 'Never' ?></p>
                    
                    <h6 class="mt-3">Status</h6>
                    <p>
                        <?php if ($notification['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                        <?php endif; ?>
                        
                        <?php if ($notification['is_sticky']): ?>
                            <span class="badge bg-primary">Sticky</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
