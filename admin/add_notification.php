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
        // Add notification
        $result = $notificationManager->addNotification([
            'title' => $title,
            'message' => $message,
            'is_active' => $isActive,
            'is_sticky' => $isSticky,
            'news_id' => $newsId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Notification added successfully.';
            header('Location: notifications.php');
            exit();
        } else {
            $error = 'Failed to add notification. Please try again.';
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
    <h1 class="mt-4">Add New Notification</h1>
    
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="notifications.php">Notifications</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add New</li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-bell me-1"></i>
                    Notification Details
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required 
                                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="5" required><?= 
                                htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="news_id" class="form-label">Link to News Article (Optional)</label>
                                    <select class="form-select" id="news_id" name="news_id">
                                        <option value="">-- Select News Article --</option>
                                        <?php foreach ($newsArticles as $article): ?>
                                            <option value="<?= $article['id'] ?>" 
                                                <?= (isset($_POST['news_id']) && $_POST['news_id'] == $article['id']) ? 'selected' : '' ?>>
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
                                               <?= isset($_POST['is_active']) ? 'checked' : 'checked' ?>>
                                        <label class="form-check-label" for="is_active">
                                            Active
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_sticky" name="is_sticky" value="1"
                                               <?= isset($_POST['is_sticky']) ? 'checked' : '' ?>>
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
                                    <input type="datetime-local" class="form-control" id="start_date" name="start_date"
                                           value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
                                    <div class="form-text">Leave empty to show immediately</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date (Optional)</label>
                                    <input type="datetime-local" class="form-control" id="end_date" name="end_date"
                                           value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>">
                                    <div class="form-text">Leave empty to show indefinitely</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="notifications.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notification
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle me-1"></i>
                    Help & Tips
                </div>
                <div class="card-body">
                    <h6>About Notifications</h6>
                    <p>Notifications are messages that appear to users on the website. They can be linked to news articles or be general announcements.</p>
                    
                    <h6 class="mt-3">Notification Types</h6>
                    <ul>
                        <li><strong>General:</strong> Standard notification without any specific link</li>
                        <li><strong>News:</strong> Linked to a specific news article</li>
                    </ul>
                    
                    <h6 class="mt-3">Status</h6>
                    <ul>
                        <li><strong>Active:</strong> Notification is visible to users</li>
                        <li><strong>Inactive:</strong> Notification is hidden from users</li>
                        <li><strong>Sticky:</strong> Notification stays at the top of the list</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize datetime pickers if needed
    document.addEventListener('DOMContentLoaded', function() {
        // You can add any client-side validation or initialization here
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
