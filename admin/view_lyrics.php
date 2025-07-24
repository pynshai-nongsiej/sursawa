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

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $errorMessage = "No lyrics ID provided.";
} else {
    $id = $_GET['id'];
    
    // Get lyrics details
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
?>

<!-- View Lyrics Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">View Lyrics</h1>
        <a href="lyrics.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Lyrics
        </a>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($lyrics)): ?>
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary"><?php echo htmlspecialchars($lyrics['title'] ?? 'Untitled'); ?></h6>
                <span class="badge bg-<?php echo isset($lyrics['status']) && $lyrics['status'] === 'published' ? 'success' : 'warning'; ?>">
                    <?php echo ucfirst($lyrics['status'] ?? 'draft'); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Artist:</strong> <?php echo htmlspecialchars($lyrics['artist_name'] ?? $lyrics['artist'] ?? 'Unknown Artist'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Language:</strong> <?php echo ucfirst(htmlspecialchars($lyrics['language'] ?? 'Unknown')); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Added:</strong> <?php echo isset($lyrics['created_at']) ? date('M d, Y', strtotime($lyrics['created_at'])) : (isset($lyrics['date_added']) ? date('M d, Y', strtotime($lyrics['date_added'])) : 'Unknown'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Last Updated:</strong> <?php echo isset($lyrics['updated_at']) ? date('M d, Y', strtotime($lyrics['updated_at'])) : 'N/A'; ?></p>
                    </div>
                </div>
                
                <hr>
                
                <h5 class="mb-3">Lyrics Content</h5>
                <div class="bg-light p-3 rounded" style="white-space: pre-wrap;">
                    <?php echo htmlspecialchars($lyrics['content'] ?? $lyrics['lyrics'] ?? 'No lyrics content available.'); ?>
                </div>
                
                <div class="mt-4">
                    <a href="edit_lyrics.php?id=<?php echo $lyrics['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i> Edit Lyrics
                    </a>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteLyricsModal">
                        <i class="fas fa-trash me-2"></i> Delete Lyrics
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Delete Lyrics Modal -->
        <div class="modal fade" id="deleteLyricsModal" tabindex="-1" aria-labelledby="deleteLyricsModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteLyricsModalLabel">Delete Lyrics</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete the lyrics: <strong><?php echo htmlspecialchars($lyrics['title'] ?? 'Selected lyrics'); ?></strong>?</p>
                        <p class="text-danger">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="lyrics.php">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $lyrics['id']; ?>">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
