<?php
// Include database configuration
require_once 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    echo "<h1>Resetting Critical Tables</h1>";
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Drop and recreate artists table
    $pdo->exec("DROP TABLE IF EXISTS artists");
    echo "<p>Dropped artists table</p>";
    
    $pdo->exec("CREATE TABLE artists (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        bio TEXT,
        image VARCHAR(255),
        genre VARCHAR(100),
        location VARCHAR(100),
        contact_email VARCHAR(255),
        contact_phone VARCHAR(50),
        social_media_links TEXT,
        website VARCHAR(255),
        featured BOOLEAN DEFAULT 0,
        verified BOOLEAN DEFAULT 0,
        subscription_tier ENUM('free', 'premium', 'pro') DEFAULT 'free',
        subscription_expiry DATE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Created artists table</p>";
    
    // Drop and recreate news table
    $pdo->exec("DROP TABLE IF EXISTS news");
    echo "<p>Dropped news table</p>";
    
    $pdo->exec("CREATE TABLE news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        image VARCHAR(255),
        author VARCHAR(100) NOT NULL,
        date_published DATETIME DEFAULT CURRENT_TIMESTAMP,
        status ENUM('draft', 'published', 'archived') DEFAULT 'published',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Created news table</p>";
    
    // Insert sample data
    echo "<h2>Inserting Sample Data</h2>";
    
    // Insert sample artists
    $pdo->exec("INSERT INTO artists (name, bio, genre, location, featured, verified, subscription_tier) VALUES 
                ('Summersalt', 'Summersalt is a Khasi band from Shillong, Meghalaya.', 'Rock', 'Shillong', 1, 1, 'pro'),
                ('Soulmate', 'Soulmate is a blues band from Shillong, Meghalaya.', 'Blues', 'Shillong', 1, 1, 'pro'),
                ('Khasi Bloodz', 'Khasi Bloodz is a hip-hop group from Shillong, Meghalaya.', 'Hip-Hop', 'Shillong', 1, 1, 'premium')");
    echo "<p>Sample artists created successfully</p>";
    
    // Insert sample news articles
    $pdo->exec("INSERT INTO news (title, content, author, image, status) VALUES 
                ('Summersalt Announces New Album', '<p>Summersalt, the popular Khasi rock band, has announced their new album titled \"Khasi Heart\" which will be released next month.</p><p>The album features 10 new songs that blend traditional Khasi music with modern rock influences.</p>', 'Admin', 'https://example.com/summersalt.jpg', 'published'),
                ('Music Festival Coming to Shillong', '<p>A major music festival featuring local Khasi artists will be held in Shillong next month.</p><p>The festival aims to promote local talent and traditional Khasi music to a wider audience.</p>', 'Admin', 'https://example.com/festival.jpg', 'published'),
                ('Khasi Bloodz Releases New Single', '<p>Khasi Bloodz has released a new single titled \"Khasi Pride\" which addresses social issues affecting the Khasi community.</p><p>The song has already garnered thousands of views on YouTube within the first week of its release.</p>', 'Admin', 'https://example.com/khasi-bloodz.jpg', 'published')");
    echo "<p>Sample news articles created successfully</p>";
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<h2>Reset Completed Successfully!</h2>";
    
} catch (PDOException $e) {
    echo "<h2>Error Resetting Tables</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    
    // Re-enable foreign key checks even if there was an error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (PDOException $e2) {
        echo "<p>Error re-enabling foreign key checks: " . $e2->getMessage() . "</p>";
    }
}
?>
