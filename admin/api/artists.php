<?php
// Include database configuration
require_once __DIR__ . '/../../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Return error response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

// Set content type to JSON
header('Content-Type: application/json');

// Handle different actions
$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'get':
        getArtist();
        break;
    case 'list':
        listArtists();
        break;
    case 'add':
        addArtist();
        break;
    case 'update':
        updateArtist();
        break;
    case 'delete':
        deleteArtist();
        break;
    case 'toggle_featured':
        toggleFeatured();
        break;
    case 'toggle_verified':
        toggleVerified();
        break;
    default:
        // Return error for invalid action
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action specified.'
        ]);
        break;
}

/**
 * Get a single artist by ID
 */
function getArtist() {
    global $pdo;
    
    $id = $_REQUEST['id'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist ID is required.'
        ]);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($artist) {
            echo json_encode([
                'success' => true,
                'data' => $artist
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Artist not found.'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * List all artists
 */
function listArtists() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM artists ORDER BY name ASC");
        $artists = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $artists
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Add a new artist
 */
function addArtist() {
    global $pdo;
    
    // Get form data
    $name = $_POST['name'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $location = $_POST['location'] ?? '';
    $contact_email = $_POST['contact_email'] ?? '';
    $contact_phone = $_POST['contact_phone'] ?? '';
    $social_media_links = $_POST['social_media_links'] ?? '';
    $website = $_POST['website'] ?? '';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $verified = isset($_POST['verified']) ? 1 : 0;
    $subscription_tier = $_POST['subscription_tier'] ?? 'free';
    
    // Validate required fields
    if (empty($name)) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist name is required.'
        ]);
        return;
    }
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = __DIR__ . '/../../uploads/artists/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image = 'uploads/artists/' . $file_name;
        }
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert artist
        $sql = "INSERT INTO artists (
            name, bio, image, genre, location, 
            contact_email, contact_phone, social_media_links, website,
            featured, verified, subscription_tier, created_by, updated_by
        ) VALUES (
            :name, :bio, :image, :genre, :location, 
            :contact_email, :contact_phone, :social_media_links, :website,
            :featured, :verified, :subscription_tier, :created_by, :created_by
        )";
        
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
            'subscription_tier' => $subscription_tier,
            'created_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            $artist_id = $pdo->lastInsertId();
            
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'create', 'artist', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $artist_id,
                'details' => "Created artist: {$name}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Artist added successfully.',
                'id' => $artist_id
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to add artist.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Update an existing artist
 */
function updateArtist() {
    global $pdo;
    
    // Get form data
    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $location = $_POST['location'] ?? '';
    $contact_email = $_POST['contact_email'] ?? '';
    $contact_phone = $_POST['contact_phone'] ?? '';
    $social_media_links = $_POST['social_media_links'] ?? '';
    $website = $_POST['website'] ?? '';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $verified = isset($_POST['verified']) ? 1 : 0;
    $subscription_tier = $_POST['subscription_tier'] ?? 'free';
    
    // Validate required fields
    if (empty($id)) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist ID is required.'
        ]);
        return;
    }
    
    if (empty($name)) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist name is required.'
        ]);
        return;
    }
    
    try {
        // Get current artist data for comparison
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $current_artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$current_artist) {
            echo json_encode([
                'success' => false,
                'message' => 'Artist not found.'
            ]);
            return;
        }
        
        // Handle image upload
        $image = $current_artist['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = __DIR__ . '/../../uploads/artists/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            // Move uploaded file
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = 'uploads/artists/' . $file_name;
                
                // Delete old image if exists
                if ($current_artist['image'] && file_exists(__DIR__ . '/../../' . $current_artist['image'])) {
                    unlink(__DIR__ . '/../../' . $current_artist['image']);
                }
            }
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update artist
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
            updated_by = :updated_by
            WHERE id = :id";
        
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
            'subscription_tier' => $subscription_tier,
            'updated_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'update', 'artist', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Updated artist: {$name}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Artist updated successfully.'
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update artist.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Delete an artist
 */
function deleteArtist() {
    global $pdo;
    
    $id = $_POST['id'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist ID is required.'
        ]);
        return;
    }
    
    try {
        // Get artist data for logging
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$artist) {
            echo json_encode([
                'success' => false,
                'message' => 'Artist not found.'
            ]);
            return;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Delete artist
        $stmt = $pdo->prepare("DELETE FROM artists WHERE id = :id");
        $result = $stmt->execute(['id' => $id]);
        
        if ($result) {
            // Delete artist image if exists
            if ($artist['image'] && file_exists(__DIR__ . '/../../' . $artist['image'])) {
                unlink(__DIR__ . '/../../' . $artist['image']);
            }
            
            // Log activity
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'delete', 'artist', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Deleted artist: {$artist['name']}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Artist deleted successfully.'
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to delete artist.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Toggle featured status
 */
function toggleFeatured() {
    global $pdo;
    
    $id = $_POST['id'] ?? 0;
    $featured = $_POST['featured'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist ID is required.'
        ]);
        return;
    }
    
    try {
        // Get artist data for logging
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$artist) {
            echo json_encode([
                'success' => false,
                'message' => 'Artist not found.'
            ]);
            return;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update featured status
        $stmt = $pdo->prepare("UPDATE artists SET featured = :featured, updated_by = :updated_by WHERE id = :id");
        $result = $stmt->execute([
            'id' => $id,
            'featured' => $featured,
            'updated_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            // Log activity
            $status = $featured ? 'featured' : 'unfeatured';
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'update', 'artist', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Set artist {$artist['name']} as {$status}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => "Artist " . ($featured ? 'featured' : 'unfeatured') . " successfully."
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update artist featured status.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Toggle verified status
 */
function toggleVerified() {
    global $pdo;
    
    $id = $_POST['id'] ?? 0;
    $verified = $_POST['verified'] ?? 0;
    
    if (!$id) {
        echo json_encode([
            'success' => false,
            'message' => 'Artist ID is required.'
        ]);
        return;
    }
    
    try {
        // Get artist data for logging
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $artist = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$artist) {
            echo json_encode([
                'success' => false,
                'message' => 'Artist not found.'
            ]);
            return;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update verified status
        $stmt = $pdo->prepare("UPDATE artists SET verified = :verified, updated_by = :updated_by WHERE id = :id");
        $result = $stmt->execute([
            'id' => $id,
            'verified' => $verified,
            'updated_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            // Log activity
            $status = $verified ? 'verified' : 'unverified';
            $log_sql = "INSERT INTO activity_log (
                user_id, action, entity_type, entity_id, details, ip_address
            ) VALUES (
                :user_id, 'update', 'artist', :entity_id, :details, :ip_address
            )";
            
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'entity_id' => $id,
                'details' => "Set artist {$artist['name']} as {$status}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => "Artist " . ($verified ? 'verified' : 'unverified') . " successfully."
            ]);
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update artist verified status.'
            ]);
        }
    } catch (PDOException $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}
