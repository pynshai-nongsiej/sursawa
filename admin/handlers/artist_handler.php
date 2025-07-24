<?php
// Include database configuration
require_once __DIR__ . '/../../db/config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Set header to JSON
header('Content-Type: application/json');

// Get the action from POST request
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'get_all':
        // Get all artists
        try {
            $sql = "SELECT * FROM artists ORDER BY id DESC";
            $stmt = $pdo->query($sql);
            $artists = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $artists]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'get_one':
        // Get a single artist
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid artist ID']);
            break;
        }
        
        try {
            $sql = "SELECT * FROM artists WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $artist = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$artist) {
                echo json_encode(['success' => false, 'message' => 'Artist not found']);
                break;
            }
            
            echo json_encode(['success' => true, 'data' => $artist]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'add':
        // Add a new artist
        try {
            // Validate required fields
            if (empty($_POST['name'])) {
                echo json_encode(['success' => false, 'message' => 'Artist name is required']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "INSERT INTO artists (
                name, bio, image, genre, location, 
                contact_email, contact_phone, social_media_links, website, 
                featured, verified, subscription_tier
            ) VALUES (
                :name, :bio, :image, :genre, :location, 
                :contact_email, :contact_phone, :social_media_links, :website, 
                :featured, :verified, :subscription_tier
            )";
            
            // Get form data with defaults
            $name = $_POST['name'];
            $bio = $_POST['bio'] ?? '';
            $image = $_POST['image'] ?? '';
            $genre = $_POST['genre'] ?? '';
            $location = $_POST['location'] ?? '';
            $contact_email = $_POST['contact_email'] ?? '';
            $contact_phone = $_POST['contact_phone'] ?? '';
            $social_media_links = $_POST['social_media_links'] ?? '';
            $website = $_POST['website'] ?? '';
            $featured = isset($_POST['featured']) ? 1 : 0;
            $verified = isset($_POST['verified']) ? 1 : 0;
            $subscription_tier = $_POST['subscription_tier'] ?? 'free';
            
            // Prepare and execute statement
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                'name' => $name,
                'bio' => $bio,
                'image' => $image,
                'genre' => $genre,
                'location' => $location,
                'contact_email' => $contact_email,
                'contact_phone' => $contact_phone,
                'social_media_links' => $social_media_links,
                'website' => $website,
                'featured' => $featured,
                'verified' => $verified,
                'subscription_tier' => $subscription_tier
            ]);
            
            if ($result) {
                $newId = $pdo->lastInsertId();
                echo json_encode([
                    'success' => true, 
                    'message' => 'Artist added successfully', 
                    'id' => $newId
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to add artist: ' . implode(', ', $stmt->errorInfo())
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update':
        // Update an existing artist
        try {
            // Validate required fields
            if (empty($_POST['name'])) {
                echo json_encode(['success' => false, 'message' => 'Artist name is required']);
                break;
            }
            
            // Validate artist ID
            $id = $_POST['id'] ?? 0;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid artist ID']);
                break;
            }
            
            // Prepare the SQL statement
            $sql = "UPDATE artists SET 
                name = :name, 
                bio = :bio, 
                image = :image, 
                genre = :genre, 
                location = :location, 
                contact_email = :contact_email, 
                contact_phone = :contact_phone, 
                social_media_links = :social_media_links, 
                website = :website, 
                featured = :featured, 
                verified = :verified, 
                subscription_tier = :subscription_tier, 
                updated_at = NOW() 
                WHERE id = :id";
            
            // Get form data with defaults
            $name = $_POST['name'];
            $bio = $_POST['bio'] ?? '';
            $image = $_POST['image'] ?? '';
            $genre = $_POST['genre'] ?? '';
            $location = $_POST['location'] ?? '';
            $contact_email = $_POST['contact_email'] ?? '';
            $contact_phone = $_POST['contact_phone'] ?? '';
            $social_media_links = $_POST['social_media_links'] ?? '';
            $website = $_POST['website'] ?? '';
            $featured = isset($_POST['featured']) ? 1 : 0;
            $verified = isset($_POST['verified']) ? 1 : 0;
            $subscription_tier = $_POST['subscription_tier'] ?? 'free';
            
            // Prepare and execute statement
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                'id' => $id,
                'name' => $name,
                'bio' => $bio,
                'image' => $image,
                'genre' => $genre,
                'location' => $location,
                'contact_email' => $contact_email,
                'contact_phone' => $contact_phone,
                'social_media_links' => $social_media_links,
                'website' => $website,
                'featured' => $featured,
                'verified' => $verified,
                'subscription_tier' => $subscription_tier
            ]);
            
            if ($result) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Artist updated successfully'
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to update artist: ' . implode(', ', $stmt->errorInfo())
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Delete an artist
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid artist ID']);
            break;
        }
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete the artist
            $sql = "DELETE FROM artists WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(['id' => $id]);
            
            if ($result) {
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Artist deleted successfully']);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Failed to delete artist']);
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
