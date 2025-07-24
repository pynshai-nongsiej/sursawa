<?php
// Start session
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database configuration
require_once '../db/config.php';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    if (empty($_POST['title']) || empty($_POST['artist']) || empty($_POST['lyrics'])) {
        // Redirect back to the form with an error
        header('Location: admin_dashboard.php?tab=upload&error=missing_fields');
        exit;
    }

    // Get the current lyrics count (for information only)
    $countSql = "SELECT COUNT(*) FROM lyrics";
    $totalLyrics = $pdo->query($countSql)->fetchColumn();

    // Sanitize and prepare data
    $title = trim($_POST['title']);
    $artistName = trim($_POST['artist']);
    $album = !empty($_POST['album']) ? trim($_POST['album']) : null;
    $language = !empty($_POST['language']) ? trim($_POST['language']) : 'Khasi';
    $lyrics = trim($_POST['lyrics']);

    try {
        // First, check if the artist exists
        $stmt = $pdo->prepare("SELECT id FROM artists WHERE name = :name LIMIT 1");
        $stmt->bindParam(':name', $artistName);
        $stmt->execute();
        $artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If artist doesn't exist, create a new one
        if (!$artist) {
            $stmt = $pdo->prepare("INSERT INTO artists (name, created_at, updated_at) VALUES (:name, NOW(), NOW())");
            $stmt->bindParam(':name', $artistName);
            $stmt->execute();
            $artistId = $pdo->lastInsertId();
        } else {
            $artistId = $artist['id'];
        }
        
        // Get the admin user ID (or set to NULL if not available)
        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        
        // Prepare SQL statement
        $sql = "INSERT INTO lyrics (title, artist_id, user_id, album, language, content, created_at, updated_at) 
                VALUES (:title, :artist_id, :user_id, :album, :language, :content, NOW(), NOW())";
        $stmt = $pdo->prepare($sql);
        
        // Bind parameters
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':artist_id', $artistId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':album', $album);
        $stmt->bindParam(':language', $language);
        $stmt->bindParam(':content', $lyrics);
        
        // Execute the statement
        $stmt->execute();
        
        // Get the ID of the newly inserted record
        $newId = $pdo->lastInsertId();
        
        // Redirect to the admin dashboard with success message
        header("Location: admin_dashboard.php?status=success");
        exit;
        
    } catch (PDOException $e) {
        // Log the error
        error_log("Error saving lyrics: " . $e->getMessage());
        
        // Redirect back with an error
        header('Location: admin_dashboard.php?tab=upload&error=database');
        exit;
    }
} else {
    // If not a POST request, redirect to the admin dashboard
    header('Location: admin_dashboard.php?tab=upload');
    exit;
}
?>
