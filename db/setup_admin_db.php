<?php
// Database setup script for the new admin dashboard
require_once 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    echo "<h1>Setting up Sursawa Khasi Admin Database</h1>";
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Drop and recreate users table
    $pdo->exec("DROP TABLE IF EXISTS users");
    echo "<p>Dropped users table</p>";
    
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        full_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'viewer',
        last_login DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Created users table</p>";
    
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
        created_by INT,
        updated_by INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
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
        status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
        created_by INT,
        updated_by INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Created news table</p>";
    
    // Drop and recreate activity_log table
    $pdo->exec("DROP TABLE IF EXISTS activity_log");
    echo "<p>Dropped activity_log table</p>";
    
    $pdo->exec("CREATE TABLE activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(50) NOT NULL,
        entity_type VARCHAR(50) NOT NULL,
        entity_id INT,
        details TEXT,
        ip_address VARCHAR(45),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Created activity_log table</p>";
    
    // Insert default admin user
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, password, email, full_name, role) 
                VALUES ('admin', '$hashedPassword', 'admin@sursawakhasi.com', 'Admin User', 'admin')");
    echo "<p>Created default admin user (username: admin, password: admin123)</p>";
    
    // Insert sample artists
    $pdo->exec("INSERT INTO artists (name, bio, genre, location, featured, verified, subscription_tier, created_by) VALUES 
                ('Summersalt', 'Summersalt is a Khasi band from Shillong, Meghalaya.', 'Rock', 'Shillong', 1, 1, 'pro', 1),
                ('Soulmate', 'Soulmate is a blues band from Shillong, Meghalaya.', 'Blues', 'Shillong', 1, 1, 'pro', 1),
                ('Khasi Bloodz', 'Khasi Bloodz is a hip-hop group from Shillong, Meghalaya.', 'Hip-Hop', 'Shillong', 1, 1, 'premium', 1)");
    echo "<p>Created sample artists</p>";
    
    // Insert sample news articles
    $pdo->exec("INSERT INTO news (title, content, author, status, created_by) VALUES 
                ('Summersalt Announces New Album', '<p>Summersalt, the popular Khasi rock band, has announced their new album titled \"Khasi Heart\" which will be released next month.</p><p>The album features 10 new songs that blend traditional Khasi music with modern rock influences.</p>', 'Admin', 'published', 1),
                ('Music Festival Coming to Shillong', '<p>A major music festival featuring local Khasi artists will be held in Shillong next month.</p><p>The festival aims to promote local talent and traditional Khasi music to a wider audience.</p>', 'Admin', 'published', 1),
                ('Khasi Bloodz Releases New Single', '<p>Khasi Bloodz has released a new single titled \"Khasi Pride\" which addresses social issues affecting the Khasi community.</p><p>The song has already garnered thousands of views on YouTube within the first week of its release.</p>', 'Admin', 'published', 1)");
    echo "<p>Created sample news articles</p>";
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<h2>Database Setup Completed Successfully!</h2>";
    echo "<p>You can now proceed to the <a href='../admin/dashboard.php'>Admin Dashboard</a>.</p>";
    
} catch (PDOException $e) {
    echo "<h2>Error Setting Up Database</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    
    // Re-enable foreign key checks even if there was an error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (PDOException $e2) {
        echo "<p>Error re-enabling foreign key checks: " . $e2->getMessage() . "</p>";
    }
}
?>
