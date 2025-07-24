<?php
// Start session
session_start();

// Set admin session directly for testing
$_SESSION['admin_logged_in'] = true;
$_SESSION['admin_username'] = 'admin';

// Include database configuration
require_once '../db/config.php';

// Get total lyrics count
$countSql = "SELECT COUNT(*) FROM lyrics";
try {
    $totalLyrics = $pdo->query($countSql)->fetchColumn();
} catch (PDOException $e) {
    $totalLyrics = 0;
}

// Define available languages
$languages = [
    'English',
    'Khasi',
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
    <style>
        .quick-access {
            margin-bottom: 20px;
        }
        .quick-access .card {
            transition: transform 0.3s;
        }
        .quick-access .card:hover {
            transform: translateY(-5px);
        }
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .badge-count {
            font-size: 1rem;
        }
    </style>
</head>
<body>
    <!-- Simple Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php" target="_blank">
                <i class="bi bi-music-note-list"></i> Lyrics Showcase
            </a>
            <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="direct_upload.php">
                            <i class="bi bi-plus-circle"></i> Upload Lyrics
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">
                            <i class="bi bi-list-check"></i> Manage Lyrics
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="bi bi-eye"></i> View Website
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="bi bi-plus-circle"></i> Upload New Lyrics</h1>
            <span class="badge bg-primary badge-count">Total Lyrics: <?php echo $totalLyrics; ?>/50</span>
        </div>
        
        <!-- Quick Access Panel -->
        <div class="row quick-access">
            <div class="col-md-4">
                <div class="card text-white bg-success h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-plus-circle display-4"></i>
                        <h5 class="card-title mt-3">Upload New Lyrics</h5>
                        <p class="card-text">Add new song lyrics to the showcase</p>
                        <a href="direct_upload.php" class="btn btn-outline-light">Upload Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-primary h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-list-check display-4"></i>
                        <h5 class="card-title mt-3">Manage Lyrics</h5>
                        <p class="card-text">View and manage all uploaded lyrics</p>
                        <a href="admin_dashboard.php" class="btn btn-outline-light">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-eye display-4"></i>
                        <h5 class="card-title mt-3">View Website</h5>
                        <p class="card-text">See how the lyrics appear to visitors</p>
                        <a href="../index.php" target="_blank" class="btn btn-outline-light">View</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Upload Form -->
        <div class="form-container">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h3 class="mb-0"><i class="bi bi-music-note-list"></i> Add New Lyrics</h3>
                </div>
                <div class="card-body">
                    <form action="save_lyrics.php" method="post">
                        <div class="mb-3">
                            <label for="title" class="form-label">Song Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="artist" class="form-label">Artist <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="artist" name="artist" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="album" class="form-label">Album</label>
                                    <input type="text" class="form-control" id="album" name="album">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="language" class="form-label">Language</label>
                                    <select class="form-select" id="language" name="language">
                                        <option value="">Select Language</option>
                                        <?php foreach ($languages as $language): ?>
                                            <option value="<?php echo $language; ?>"><?php echo $language; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="lyrics" class="form-label">Lyrics <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="lyrics" name="lyrics" rows="10" required></textarea>
                            <div class="form-text">Enter the full lyrics of the song. Use line breaks for proper formatting.</div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-save"></i> Save Lyrics
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Lyrics Showcase. All rights reserved.</p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
