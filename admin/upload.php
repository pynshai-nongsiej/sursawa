<?php
// Start session
session_start();

// Debug info - comment out in production
error_log("Upload page accessed. Session ID: " . session_id());
error_log("Session data: " . print_r($_SESSION, true));

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    error_log("Not logged in, redirecting to index.php");
    header('Location: index.php');
    exit;
}

// If we get here, user is logged in
error_log("Admin is logged in, proceeding to upload page");

// Include database configuration
require_once '../db/config.php';

// Get total lyrics count
$countSql = "SELECT COUNT(*) FROM lyrics";
$totalLyrics = $pdo->query($countSql)->fetchColumn();

// Check if we've reached the maximum limit
$maxLimitReached = ($totalLyrics >= 50);

// Define common languages for the dropdown
$languages = [
    'English',
    'Spanish',
    'French',
    'German',
    'Italian',
    'Portuguese',
    'Russian',
    'Japanese',
    'Chinese',
    'Korean',
    'Hindi',
    'Arabic',
    'Other'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Lyrics - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="bi bi-plus-circle"></i> Upload New Lyrics</h1>
            <span class="badge bg-primary badge-count">Total Lyrics: <?php echo $totalLyrics; ?>/50</span>
        </div>
        
        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> Lyrics successfully saved! You can add another song below.
            </div>
        <?php endif; ?>

        <!-- Admin Actions -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card admin-card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0"><i class="bi bi-plus-circle"></i> Upload Lyrics</h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text">You are here. Add new songs with lyrics to your collection.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0"><i class="bi bi-list"></i> Manage Lyrics</h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text">View, edit, and delete lyrics in your collection.</p>
                        <a href="admin_dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card admin-card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0"><i class="bi bi-eye"></i> Preview Site</h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text">See how your lyrics appear to visitors.</p>
                        <a href="../index.php" target="_blank" class="btn btn-info">View Website</a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($maxLimitReached): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i> <strong>Error:</strong> You have reached the maximum limit of 50 lyrics. Please delete some entries before adding new ones.
            </div>
        <?php else: ?>
            <!-- Upload Form -->
            <div class="form-container">
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="bi bi-music-note-beamed"></i> Upload New Lyrics</h4>
                    </div>
                    <div class="card-body">
                        <p class="lead">Use this form to add new lyrics to your showcase. Fields marked with * are required.</p>
                        <form action="save_lyrics.php" method="POST">
                            <div class="mb-3">
                                <label for="title" class="form-label">Song Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="artist" class="form-label">Artist *</label>
                                <input type="text" class="form-control" id="artist" name="artist" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="album" class="form-label">Album</label>
                                <input type="text" class="form-control" id="album" name="album">
                            </div>
                            
                            <div class="mb-3">
                                <label for="language" class="form-label">Language</label>
                                <select class="form-select" id="language" name="language">
                                    <option value="">Select Language</option>
                                    <?php foreach ($languages as $language): ?>
                                        <option value="<?php echo htmlspecialchars($language); ?>"><?php echo htmlspecialchars($language); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="lyrics" class="form-label">Lyrics *</label>
                                <textarea class="form-control" id="lyrics" name="lyrics" rows="10" required></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-save"></i> Save Lyrics
                                </button>
                                <a href="admin_dashboard.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Lyrics Showcase. All rights reserved.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
