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

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        try {
            $id = $_POST['id'];
            $title = $_POST['title'];
            $artist_id = $_POST['artist_id'];
            $content = $_POST['content'];
            $language = $_POST['language'];
            $status = $_POST['status'];
            
            // Get artist name for the artist field
            $artistStmt = $pdo->prepare("SELECT name FROM artists WHERE id = ?");
            $artistStmt->execute([$artist_id]);
            $artist_name = $artistStmt->fetchColumn();
            
            if (!$artist_name) {
                $artist_name = "Unknown Artist"; // Fallback if artist not found
            }
            
            $stmt = $pdo->prepare("UPDATE lyrics SET title = ?, artist_id = ?, content = ?, language = ?, 
                                  status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$title, $artist_id, $content, $language, $status, $id]);
            
            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], 'update', 'lyrics', $id, "Updated lyrics: $title"]);
            
            $successMessage = "Lyrics updated successfully!";
        } catch (PDOException $e) {
            $errorMessage = "Error updating lyrics: " . $e->getMessage();
        }
    }
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $errorMessage = "No lyrics ID provided.";
} else {
    $id = $_GET['id'];
    
    // Get lyrics details if not already submitted
    if (!isset($successMessage)) {
        try {
            $stmt = $pdo->prepare("SELECT l.*, a.name as artist_name 
                                  FROM lyrics l
                                  LEFT JOIN artists a ON l.artist_id = a.id
                                  WHERE l.id = ?");
            $stmt->execute([$id]);
            $lyrics = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$lyrics) {
                // Try alternative query if the first one fails
                $stmt = $pdo->prepare("SELECT * FROM lyrics WHERE id = ?");
                $stmt->execute([$id]);
                $lyrics = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$lyrics) {
                    $errorMessage = "Lyrics not found.";
                }
            }
        } catch (PDOException $e) {
            $errorMessage = "Error fetching lyrics: " . $e->getMessage();
        }
    }
}

// Get all artists for the dropdown
try {
    $artists = $pdo->query("SELECT id, name FROM artists ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error fetching artists: " . $e->getMessage();
    $artists = [];
}
?>

<!-- Edit Lyrics Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Lyrics</h1>
        <a href="lyrics.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Lyrics
        </a>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $successMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <div class="mt-2">
                <a href="lyrics.php" class="btn btn-sm btn-primary">Return to Lyrics List</a>
                <a href="view_lyrics.php?id=<?php echo $id; ?>" class="btn btn-sm btn-info">View Lyrics</a>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($lyrics) && !isset($successMessage)): ?>
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Edit Lyrics: <?php echo htmlspecialchars($lyrics['title'] ?? 'Untitled'); ?></h6>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?php echo $lyrics['id']; ?>">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($lyrics['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="artist_id" class="form-label">Artist</label>
                        <select class="form-select" id="artist_id" name="artist_id" required>
                            <option value="">Select Artist</option>
                            <?php foreach ($artists as $artist): ?>
                                <option value="<?php echo $artist['id']; ?>" <?php echo (isset($lyrics['artist_id']) && $lyrics['artist_id'] == $artist['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($artist['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="language" class="form-label">Language</label>
                        <select class="form-select" id="language" name="language" required>
                            <option value="khasi" <?php echo (isset($lyrics['language']) && $lyrics['language'] == 'khasi') ? 'selected' : ''; ?>>Khasi</option>
                            <option value="english" <?php echo (isset($lyrics['language']) && $lyrics['language'] == 'english') ? 'selected' : ''; ?>>English</option>
                            <option value="hindi" <?php echo (isset($lyrics['language']) && $lyrics['language'] == 'hindi') ? 'selected' : ''; ?>>Hindi</option>
                            <option value="other" <?php echo (isset($lyrics['language']) && $lyrics['language'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Lyrics Content</label>
                        <textarea class="form-control" id="content" name="content" rows="15" required><?php echo htmlspecialchars($lyrics['content'] ?? $lyrics['lyrics'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="draft" <?php echo (isset($lyrics['status']) && $lyrics['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo (isset($lyrics['status']) && $lyrics['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                        </select>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                        <a href="lyrics.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
