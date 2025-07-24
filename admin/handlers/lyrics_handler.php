<?php
// Start session
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Include database configuration
require_once '../../db/config.php';

// Set header to JSON
header('Content-Type: application/json');

// Get the action from POST data
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Handle different actions
switch ($action) {
    case 'get_all':
        // Get all lyrics
        try {
            $sql = "SELECT l.*, a.name as artist_name 
                    FROM lyrics l 
                    LEFT JOIN artists a ON l.artist_id = a.id 
                    ORDER BY l.date_added DESC";
            $stmt = $pdo->query($sql);
            $lyrics = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $lyrics]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single lyric
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lyric ID']);
            break;
        }
        
        try {
            $sql = "SELECT l.*, a.name as artist_name 
                    FROM lyrics l 
                    LEFT JOIN artists a ON l.artist_id = a.id 
                    WHERE l.id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $lyric = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$lyric) {
                echo json_encode(['success' => false, 'message' => 'Lyric not found']);
                break;
            }
            
            echo json_encode(['success' => true, 'data' => $lyric]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'add':
        // Add a new lyric
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $artist_id = isset($_POST['artist_id']) ? intval($_POST['artist_id']) : 0;
        $lyrics_text = isset($_POST['lyrics_text']) ? trim($_POST['lyrics_text']) : '';
        $album = isset($_POST['album']) ? trim($_POST['album']) : '';
        $year = isset($_POST['year']) ? trim($_POST['year']) : '';
        $language = isset($_POST['language']) ? trim($_POST['language']) : 'khasi';
        $genre = isset($_POST['genre']) ? trim($_POST['genre']) : '';
        $youtube_link = isset($_POST['youtube_link']) ? trim($_POST['youtube_link']) : '';
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Validate required fields
        if (empty($title) || empty($lyrics_text) || $artist_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            break;
        }
        
        try {
            $sql = "INSERT INTO lyrics (title, artist_id, lyrics_text, album, year, language, genre, youtube_link, featured, date_added) 
                    VALUES (:title, :artist_id, :lyrics_text, :album, :year, :language, :genre, :youtube_link, :featured, NOW())";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                'title' => $title,
                'artist_id' => $artist_id,
                'lyrics_text' => $lyrics_text,
                'album' => $album,
                'year' => $year,
                'language' => $language,
                'genre' => $genre,
                'youtube_link' => $youtube_link,
                'featured' => $featured
            ]);
            
            if ($result) {
                $newId = $pdo->lastInsertId();
                echo json_encode(['success' => true, 'message' => 'Lyric added successfully', 'id' => $newId]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add lyric']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update':
        // Update an existing lyric
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $artist_id = isset($_POST['artist_id']) ? intval($_POST['artist_id']) : 0;
        $lyrics_text = isset($_POST['lyrics_text']) ? trim($_POST['lyrics_text']) : '';
        $album = isset($_POST['album']) ? trim($_POST['album']) : '';
        $year = isset($_POST['year']) ? trim($_POST['year']) : '';
        $language = isset($_POST['language']) ? trim($_POST['language']) : 'khasi';
        $genre = isset($_POST['genre']) ? trim($_POST['genre']) : '';
        $youtube_link = isset($_POST['youtube_link']) ? trim($_POST['youtube_link']) : '';
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Validate required fields
        if ($id <= 0 || empty($title) || empty($lyrics_text) || $artist_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            break;
        }
        
        try {
            $sql = "UPDATE lyrics SET 
                    title = :title, 
                    artist_id = :artist_id, 
                    lyrics_text = :lyrics_text, 
                    album = :album, 
                    year = :year, 
                    language = :language, 
                    genre = :genre, 
                    youtube_link = :youtube_link, 
                    featured = :featured 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                'id' => $id,
                'title' => $title,
                'artist_id' => $artist_id,
                'lyrics_text' => $lyrics_text,
                'album' => $album,
                'year' => $year,
                'language' => $language,
                'genre' => $genre,
                'youtube_link' => $youtube_link,
                'featured' => $featured
            ]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Lyric updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update lyric']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Delete a lyric
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lyric ID']);
            break;
        }
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related likes first
            $sqlLikes = "DELETE FROM lyrics_likes WHERE lyrics_id = :id";
            $stmtLikes = $pdo->prepare($sqlLikes);
            $stmtLikes->execute(['id' => $id]);
            
            // Delete related views
            $sqlViews = "DELETE FROM lyrics_views WHERE lyrics_id = :id";
            $stmtViews = $pdo->prepare($sqlViews);
            $stmtViews->execute(['id' => $id]);
            
            // Delete the lyric itself
            $sqlLyric = "DELETE FROM lyrics WHERE id = :id";
            $stmtLyric = $pdo->prepare($sqlLyric);
            $result = $stmtLyric->execute(['id' => $id]);
            
            if ($result) {
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Lyric deleted successfully']);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Failed to delete lyric']);
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
