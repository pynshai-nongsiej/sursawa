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
    if (isset($_POST['action'])) {
        // Handle different actions
        switch ($_POST['action']) {
            case 'add':
                // Add new lyrics
                try {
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
                    
                    $stmt = $pdo->prepare("INSERT INTO lyrics (title, artist_id, content, language, status, created_at, updated_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$title, $artist_id, $content, $language, $status]);
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'create', 'lyrics', $pdo->lastInsertId(), "Added new lyrics: $title"]);
                    
                    $successMessage = "Lyrics added successfully!";
                } catch (PDOException $e) {
                    $errorMessage = "Error adding lyrics: " . $e->getMessage();
                }
                break;
                
            case 'edit':
                // Edit existing lyrics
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
                break;
                
            case 'delete':
                // Delete lyrics
                try {
                    $id = $_POST['id'];
                    
                    // Get lyrics title for activity log
                    $stmt = $pdo->prepare("SELECT title FROM lyrics WHERE id = ?");
                    $stmt->execute([$id]);
                    $title = $stmt->fetchColumn();
                    
                    $stmt = $pdo->prepare("DELETE FROM lyrics WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'delete', 'lyrics', $id, "Deleted lyrics: $title"]);
                    
                    $successMessage = "Lyrics deleted successfully!";
                } catch (PDOException $e) {
                    $errorMessage = "Error deleting lyrics: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all lyrics with artist names
try {
    $lyrics = $pdo->query("SELECT l.*, a.name as artist_name 
                          FROM lyrics l
                          LEFT JOIN artists a ON l.artist_id = a.id
                          ORDER BY l.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If the error is about the artist_id column, try an alternative query
    if (strpos($e->getMessage(), "artist_id") !== false) {
        try {
            $lyrics = $pdo->query("SELECT l.*, l.artist as artist_name 
                                  FROM lyrics l
                                  ORDER BY l.date_added DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            $errorMessage = "Error fetching lyrics: " . $e2->getMessage();
            $lyrics = [];
        }
    } else {
        $errorMessage = "Error fetching lyrics: " . $e->getMessage();
        $lyrics = [];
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

<!-- Lyrics Management Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Lyrics Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLyricsModal">
            <i class="fas fa-plus me-2"></i> Add New Lyrics
        </button>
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
    
    <!-- Lyrics Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Lyrics</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="lyricsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Language</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lyrics as $lyric): ?>
                        <tr>
                            <td><?php echo $lyric['id']; ?></td>
                            <td><?php echo htmlspecialchars($lyric['title'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($lyric['artist_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($lyric['language'] ?? ''); ?></td>
                            <td>
                                <span class="badge bg-<?php echo isset($lyric['status']) && $lyric['status'] === 'published' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($lyric['status'] ?? 'draft'); ?>
                                </span>
                            </td>
                            <td><?php echo isset($lyric['created_at']) ? date('M d, Y', strtotime($lyric['created_at'])) : (isset($lyric['date_added']) ? date('M d, Y', strtotime($lyric['date_added'])) : 'N/A'); ?></td>
                            <td>
                                <a href="view_lyrics.php?id=<?php echo $lyric['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit_lyrics.php?id=<?php echo $lyric['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteLyrics(<?php echo $lyric['id']; ?>, '<?php echo addslashes(htmlspecialchars($lyric['title'] ?? '')); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($lyrics)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No lyrics found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Lyrics Modal -->
<div class="modal fade" id="addLyricsModal" tabindex="-1" aria-labelledby="addLyricsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addLyricsModalLabel">Add New Lyrics</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="artist_id" class="form-label">Artist</label>
                        <select class="form-select" id="artist_id" name="artist_id" required>
                            <option value="">Select Artist</option>
                            <?php foreach ($artists as $artist): ?>
                                <option value="<?php echo $artist['id']; ?>"><?php echo htmlspecialchars($artist['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="language" class="form-label">Language</label>
                        <select class="form-select" id="language" name="language" required>
                            <option value="khasi">Khasi</option>
                            <option value="english">English</option>
                            <option value="hindi">Hindi</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Lyrics Content</label>
                        <textarea class="form-control" id="content" name="content" rows="10" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Lyrics</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Lyrics Modal -->
<div class="modal fade" id="editLyricsModal" tabindex="-1" aria-labelledby="editLyricsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editLyricsModalLabel">Edit Lyrics</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="edit_title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_artist_id" class="form-label">Artist</label>
                        <select class="form-select" id="edit_artist_id" name="artist_id" required>
                            <option value="">Select Artist</option>
                            <?php foreach ($artists as $artist): ?>
                                <option value="<?php echo $artist['id']; ?>"><?php echo htmlspecialchars($artist['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_language" class="form-label">Language</label>
                        <select class="form-select" id="edit_language" name="language" required>
                            <option value="khasi">Khasi</option>
                            <option value="english">English</option>
                            <option value="hindi">Hindi</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_content" class="form-label">Lyrics Content</label>
                        <textarea class="form-control" id="edit_content" name="content" rows="10" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Status</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Lyrics</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Lyrics Modal -->
<div class="modal fade" id="viewLyricsModal" tabindex="-1" aria-labelledby="viewLyricsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewLyricsModalLabel">View Lyrics</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h4 id="view_title" class="mb-3"></h4>
                <pre id="view_content" class="p-3 bg-light" style="white-space: pre-wrap;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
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
                <p>Are you sure you want to delete the lyrics: <strong id="delete_title"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add jQuery if not already included -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- JavaScript for handling modals -->
<script>
// Initialize DataTable when the document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#lyricsTable').DataTable();
});

// Function to view lyrics details
function viewLyrics(id, title, content) {
    try {
        console.log('View lyrics clicked:', id, title);
        
        // Set content
        document.getElementById('view_title').textContent = title || 'No Title';
        document.getElementById('view_content').textContent = content || 'No content available';
        
        // Try multiple methods to show the modal
        try {
            // Method 1: jQuery
            $('#viewLyricsModal').modal('show');
        } catch (e) {
            try {
                // Method 2: Bootstrap 5 native
                var modal = new bootstrap.Modal(document.getElementById('viewLyricsModal'));
                modal.show();
            } catch (e2) {
                // Method 3: Direct DOM manipulation
                document.getElementById('viewLyricsModal').classList.add('show');
                document.getElementById('viewLyricsModal').style.display = 'block';
                document.body.classList.add('modal-open');
                
                // Create backdrop
                var backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                document.body.appendChild(backdrop);
            }
        }
    } catch (error) {
        console.error('Error showing view modal:', error);
        alert('There was an error viewing the lyrics. Please try again.');
    }
}

// Function to edit lyrics
function editLyrics(id, title, artist, content, language, status) {
    try {
        console.log('Edit lyrics clicked:', id, title);
        
        // Set form values
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_title').value = title || '';
        document.getElementById('edit_artist_id').value = artist || '';
        document.getElementById('edit_content').value = content || '';
        document.getElementById('edit_language').value = language || 'khasi';
        document.getElementById('edit_status').value = status || 'draft';
        
        // Try multiple methods to show the modal
        try {
            // Method 1: jQuery
            $('#editLyricsModal').modal('show');
        } catch (e) {
            try {
                // Method 2: Bootstrap 5 native
                var modal = new bootstrap.Modal(document.getElementById('editLyricsModal'));
                modal.show();
            } catch (e2) {
                // Method 3: Direct DOM manipulation
                document.getElementById('editLyricsModal').classList.add('show');
                document.getElementById('editLyricsModal').style.display = 'block';
                document.body.classList.add('modal-open');
                
                // Create backdrop
                var backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                document.body.appendChild(backdrop);
            }
        }
    } catch (error) {
        console.error('Error showing edit modal:', error);
        alert('There was an error editing the lyrics. Please try again.');
    }
}

// Function to delete lyrics
function deleteLyrics(id, title) {
    try {
        console.log('Delete lyrics clicked:', id, title);
        
        // Set values
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_title').textContent = title || 'Selected lyrics';
        
        // Try multiple methods to show the modal
        try {
            // Method 1: jQuery
            $('#deleteLyricsModal').modal('show');
        } catch (e) {
            try {
                // Method 2: Bootstrap 5 native
                var modal = new bootstrap.Modal(document.getElementById('deleteLyricsModal'));
                modal.show();
            } catch (e2) {
                // Method 3: Direct DOM manipulation
                document.getElementById('deleteLyricsModal').classList.add('show');
                document.getElementById('deleteLyricsModal').style.display = 'block';
                document.body.classList.add('modal-open');
                
                // Create backdrop
                var backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                document.body.appendChild(backdrop);
            }
        }
    } catch (error) {
        console.error('Error showing delete modal:', error);
        alert('There was an error preparing to delete the lyrics. Please try again.');
    }
}
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
