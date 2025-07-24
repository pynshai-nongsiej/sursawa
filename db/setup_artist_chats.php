<?php
/**
 * Database Setup Script for Artist Chat System
 * 
 * This script creates the necessary tables for the artist chat system:
 * - artist_chat_rooms: Stores information about artist chat rooms
 * - artist_chat_messages: Stores all artist chat messages
 * - artist_follows: Tracks which users follow which artists
 */

// Include database configuration
require_once 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    echo "<h1>Setting up Artist Chat System</h1>";
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Create artist_chat_rooms table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS artist_chat_rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            artist_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            premium_only TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE
        )
    ");
    echo "<p>Created artist_chat_rooms table</p>";
    
    // Create artist_chat_messages table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS artist_chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            room_id INT NOT NULL,
            user_id INT,
            artist_id INT,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_id) REFERENCES artist_chat_rooms(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE SET NULL
        )
    ");
    echo "<p>Created artist_chat_messages table</p>";
    
    // Create artist_follows table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS artist_follows (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            artist_id INT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE,
            UNIQUE KEY user_artist (user_id, artist_id)
        )
    ");
    echo "<p>Created artist_follows table</p>";
    
    // Insert sample data for artist chat rooms
    // Get existing artists
    $stmt = $pdo->query("SELECT id, name FROM artists");
    $artists = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($artists)) {
        echo "<h2>Creating sample chat rooms for artists</h2>";
        
        foreach ($artists as $artist) {
            // Create a general chat room (free)
            $stmt = $pdo->prepare("
                INSERT INTO artist_chat_rooms (artist_id, name, description, premium_only) 
                VALUES (?, ?, ?, 0)
            ");
            $stmt->execute([
                $artist['id'],
                'General Chat',
                'Chat with fans and discuss music with ' . $artist['name'],
            ]);
            
            // Create a fan club chat room (premium)
            $stmt = $pdo->prepare("
                INSERT INTO artist_chat_rooms (artist_id, name, description, premium_only) 
                VALUES (?, ?, ?, 1)
            ");
            $stmt->execute([
                $artist['id'],
                'Fan Club',
                'Premium chat room for dedicated fans of ' . $artist['name'],
            ]);
            
            // Create a third room specific to the artist
            $roomNames = [
                'Behind the Music',
                'Lyrics Discussion',
                'Upcoming Shows',
                'Music Production',
                'Live Sessions'
            ];
            $randomRoomName = $roomNames[array_rand($roomNames)];
            
            $stmt = $pdo->prepare("
                INSERT INTO artist_chat_rooms (artist_id, name, description, premium_only) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $artist['id'],
                $randomRoomName,
                'Discuss ' . $randomRoomName . ' with ' . $artist['name'] . ' and other fans',
                rand(0, 1) // Randomly make it premium or free
            ]);
            
            echo "<p>Created chat rooms for {$artist['name']}</p>";
        }
    } else {
        echo "<p>No artists found in the database. Please add artists first.</p>";
    }
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<h2>Artist Chat System Setup Completed Successfully!</h2>";
    echo "<p>You can now visit the <a href='../artist-chats.php'>Artist Chats</a> page.</p>";
    
} catch (PDOException $e) {
    echo "<h2>Error Setting Up Artist Chat System</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    
    // Re-enable foreign key checks even if there was an error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (PDOException $e2) {
        echo "<p>Error re-enabling foreign key checks: " . $e2->getMessage() . "</p>";
    }
}
?>
