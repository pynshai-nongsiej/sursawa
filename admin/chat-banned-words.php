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
$page_title = "Banned Words Management | Admin Dashboard";
$active_page = 'chat-management';

// Initialize variables
$success_message = '';
$error_message = '';
$room_id = $_GET['room_id'] ?? null;
$action = $_GET['action'] ?? '';
$word_id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new banned word
    if (isset($_POST['add_word'])) {
        $word = trim($_POST['word']);
        $replacement = trim($_POST['replacement']) ?: null;
        $room_id = $_POST['room_id'] ?: null;
        
        if (empty($word)) {
            $error_message = "Word is required";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO chat_banned_words 
                    (word, replacement, room_id, added_by, added_at) 
                    VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$word, $replacement, $room_id, $_SESSION['user_id']]);
                
                // Log the action
                $log_details = "Added banned word: '$word'" . 
                               ($replacement ? " with replacement: '$replacement'" : " (blocked)") . 
                               ($room_id ? " for room #$room_id" : " for all rooms");
                
                $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                    (action, performed_by, target_room_id, details, performed_at) 
                    VALUES ('add_banned_word', ?, ?, ?, NOW())");
                $stmt->execute([$_SESSION['user_id'], $room_id, $log_details]);
                
                $success_message = "Word added to ban list successfully";
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
    
    // Delete banned word
    if (isset($_POST['delete_word'])) {
        $word_id = $_POST['word_id'] ?? null;
        
        if ($word_id) {
            try {
                // Get word details for logging
                $stmt = $pdo->prepare("SELECT word, replacement, room_id FROM chat_banned_words WHERE id = ?");
                $stmt->execute([$word_id]);
                $word_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($word_data) {
                    // Delete the word
                    $stmt = $pdo->prepare("DELETE FROM chat_banned_words WHERE id = ?");
                    $stmt->execute([$word_id]);
                    
                    // Log the action
                    $log_details = "Removed banned word: '{$word_data['word']}'" . 
                                   ($word_data['room_id'] ? " from room #{$word_data['room_id']}" : " from all rooms");
                    
                    $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                        (action, performed_by, target_room_id, details, performed_at) 
                        VALUES ('remove_banned_word', ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $word_data['room_id'], $log_details]);
                    
                    $success_message = "Word removed from ban list successfully";
                } else {
                    $error_message = "Word not found";
                }
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        } else {
            $error_message = "Invalid word ID";
        }
    }
    
    // Import banned words
    if (isset($_POST['import_words'])) {
        $words_list = trim($_POST['words_list']);
        $room_id = $_POST['room_id'] ?: null;
        $replacement = trim($_POST['replacement']) ?: null;
        
        if (empty($words_list)) {
            $error_message = "Words list is required";
        } else {
            try {
                // Split the list by newlines, commas, or semicolons
                $words = preg_split('/[\r\n,;]+/', $words_list, -1, PREG_SPLIT_NO_EMPTY);
                $words = array_map('trim', $words);
                $words = array_filter($words);
                
                if (empty($words)) {
                    $error_message = "No valid words found in the list";
                } else {
                    $added_count = 0;
                    $stmt = $pdo->prepare("INSERT IGNORE INTO chat_banned_words 
                        (word, replacement, room_id, added_by, added_at) 
                        VALUES (?, ?, ?, ?, NOW())");
                    
                    foreach ($words as $word) {
                        $stmt->execute([$word, $replacement, $room_id, $_SESSION['user_id']]);
                        if ($stmt->rowCount() > 0) {
                            $added_count++;
                        }
                    }
                    
                    // Log the action
                    $log_details = "Imported $added_count banned words" . 
                                   ($replacement ? " with replacement: '$replacement'" : " (blocked)") . 
                                   ($room_id ? " for room #$room_id" : " for all rooms");
                    
                    $stmt = $pdo->prepare("INSERT INTO chat_moderation_logs 
                        (action, performed_by, target_room_id, details, performed_at) 
                        VALUES ('import_banned_words', ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $room_id, $log_details]);
                    
                    $success_message = "$added_count words added to ban list successfully";
                }
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch banned words
try {
    $params = [];
    $query = "SELECT w.*, r.name as room_name, u.username as added_by_name 
             FROM chat_banned_words w 
             LEFT JOIN chat_rooms r ON w.room_id = r.id 
             LEFT JOIN users u ON w.added_by = u.id";
             
    if ($room_id) {
        $query .= " WHERE w.room_id = ?";
        $params[] = $room_id;
    }
    
    $query .= " ORDER BY w.added_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $banned_words = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $banned_words = [];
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
    <h1 class="mt-4">Banned Words Management</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="chat-management.php">Chat Management</a></li>
        <li class="breadcrumb-item active">Banned Words</li>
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
    
    <div class="row">
        <div class="col-lg-6">
            <!-- Add Word Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-ban me-1"></i>
                    Add New Banned Word
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="word" class="form-label">Word or Phrase</label>
                            <input type="text" class="form-control" id="word" name="word" required>
                            <div class="form-text">This word or phrase will be banned from chat messages</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="replacement" class="form-label">Replacement (Optional)</label>
                            <input type="text" class="form-control" id="replacement" name="replacement">
                            <div class="form-text">If provided, the banned word will be replaced with this text. If left empty, messages containing this word will be blocked.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="room_id" class="form-label">Apply to Room (Optional)</label>
                            <select class="form-select" id="room_id" name="room_id">
                                <option value="">All Rooms</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?php echo $room['id']; ?>" <?php echo $room_id == $room['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($room['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">If selected, this word will only be banned in the specified room. Otherwise, it will be banned in all rooms.</div>
                        </div>
                        
                        <button type="submit" name="add_word" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-1"></i> Add Word
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Import Words Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-file-import me-1"></i>
                    Import Banned Words
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="words_list" class="form-label">Words List</label>
                            <textarea class="form-control" id="words_list" name="words_list" rows="5" required></textarea>
                            <div class="form-text">Enter one word per line, or separate with commas or semicolons</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="import_replacement" class="form-label">Replacement for All (Optional)</label>
                            <input type="text" class="form-control" id="import_replacement" name="replacement">
                            <div class="form-text">If provided, all imported words will use this replacement. If left empty, messages containing these words will be blocked.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="import_room_id" class="form-label">Apply to Room (Optional)</label>
                            <select class="form-select" id="import_room_id" name="room_id">
                                <option value="">All Rooms</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?php echo $room['id']; ?>" <?php echo $room_id == $room['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($room['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" name="import_words" class="btn btn-primary">
                            <i class="fas fa-file-import me-1"></i> Import Words
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <!-- Banned Words List -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-list me-1"></i>
                        Banned Words List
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
                    <form method="get" action="" class="d-flex">
                        <select class="form-select form-select-sm me-2" name="room_id" onchange="this.form.submit()">
                            <option value="">All Rooms</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['id']; ?>" <?php echo $room_id == $room['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($room['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <?php if (empty($banned_words)): ?>
                        <p class="text-muted">No banned words found</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="bannedWordsTable">
                                <thead>
                                    <tr>
                                        <th>Word/Phrase</th>
                                        <th>Replacement</th>
                                        <th>Room</th>
                                        <th>Added By</th>
                                        <th>Added On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($banned_words as $word): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($word['word']); ?></td>
                                            <td>
                                                <?php if ($word['replacement']): ?>
                                                    <?php echo htmlspecialchars($word['replacement']); ?>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Blocked</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($word['room_id']): ?>
                                                    <?php echo htmlspecialchars($word['room_name']); ?>
                                                <?php else: ?>
                                                    <span class="badge bg-primary">All Rooms</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($word['added_by_name'] ?? 'System'); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($word['added_at'])); ?></td>
                                            <td>
                                                <form method="post" action="" class="d-inline">
                                                    <input type="hidden" name="word_id" value="<?php echo $word['id']; ?>">
                                                    <button type="submit" name="delete_word" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to remove this word from the ban list?');">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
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
</div>

<!-- Page level scripts -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTable
        if (document.getElementById('bannedWordsTable')) {
            new DataTable('#bannedWordsTable', {
                order: [[4, 'desc']],
                pageLength: 25
            });
        }
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
