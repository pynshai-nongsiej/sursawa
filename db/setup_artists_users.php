<?php
// Include database configuration
require_once 'config.php';

try {
    // Create artists table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS artists (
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
    
    // Create users table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        role ENUM('user', 'artist', 'admin', 'moderator') DEFAULT 'user',
        profile_image VARCHAR(255),
        bio TEXT,
        location VARCHAR(100),
        subscription_tier ENUM('free', 'premium', 'pro') DEFAULT 'free',
        subscription_expiry DATE,
        last_login DATETIME,
        account_status ENUM('active', 'suspended', 'banned') DEFAULT 'active',
        email_verified BOOLEAN DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Create billing table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS billing (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        transaction_id VARCHAR(100),
        amount DECIMAL(10,2) NOT NULL,
        currency VARCHAR(10) DEFAULT 'INR',
        payment_method VARCHAR(50),
        payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
        subscription_tier ENUM('free', 'premium', 'pro'),
        subscription_duration INT, /* in months */
        transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Create artist_follows table for user-artist relationships
    $pdo->exec("CREATE TABLE IF NOT EXISTS artist_follows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        artist_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE,
        UNIQUE KEY unique_follow (user_id, artist_id)
    )");
    
    // Insert sample artists if the artists table is empty
    $count = $pdo->query("SELECT COUNT(*) FROM artists")->fetchColumn();
    
    if ($count == 0) {
        // Sample artists
        $sample_artists = [
            [
                'name' => 'Summersalt',
                'bio' => 'Summersalt is a popular Khasi band known for blending traditional Khasi sounds with modern rock influences. Their music often explores themes of identity, nature, and cultural heritage.',
                'image' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'genre' => 'Rock, Folk Fusion',
                'location' => 'Shillong, Meghalaya',
                'featured' => 1,
                'verified' => 1,
                'subscription_tier' => 'premium'
            ],
            [
                'name' => 'Khasi Bloodz',
                'bio' => 'Khasi Bloodz is a hip-hop group from Shillong known for their socially conscious lyrics and blend of traditional Khasi elements with contemporary hip-hop. Their music addresses issues like cultural identity and social justice.',
                'image' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'genre' => 'Hip-Hop, Rap',
                'location' => 'Shillong, Meghalaya',
                'featured' => 1,
                'verified' => 1,
                'subscription_tier' => 'pro'
            ],
            [
                'name' => 'Mebanlamphang Lyngdoh',
                'bio' => 'Mebanlamphang Lyngdoh is a rising Khasi artist known for her unique blend of folk and contemporary music. Her goal is to preserve Khasi language and traditions through music that appeals to younger generations.',
                'image' => 'https://images.unsplash.com/photo-1516873240891-4bf014598ab4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'genre' => 'Folk, Contemporary',
                'location' => 'Shillong, Meghalaya',
                'featured' => 0,
                'verified' => 1,
                'subscription_tier' => 'free'
            ],
            [
                'name' => 'Suk',
                'bio' => 'Suk is a talented Khasi musician known for his innovative approach to traditional music. His performances blend ancient Khasi melodies with modern arrangements, creating a unique sound that resonates with audiences of all ages.',
                'image' => 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80',
                'genre' => 'Traditional, Fusion',
                'location' => 'Sohra, Meghalaya',
                'featured' => 0,
                'verified' => 0,
                'subscription_tier' => 'free'
            ],
            [
                'name' => 'Banpynkhrawnam Nongbri',
                'bio' => 'Banpynkhrawnam Nongbri is a Shillong-based filmmaker and musician who documents traditional Khasi musical practices. His documentary "Sounds of the Sacred Forests" won the Best Cultural Documentary award at the International Indigenous Film Festival.',
                'image' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2069&q=80',
                'genre' => 'Documentary, Traditional',
                'location' => 'Shillong, Meghalaya',
                'featured' => 0,
                'verified' => 1,
                'subscription_tier' => 'premium'
            ]
        ];
        
        // Insert sample artists
        $insertSql = "INSERT INTO artists (name, bio, image, genre, location, featured, verified, subscription_tier) VALUES (:name, :bio, :image, :genre, :location, :featured, :verified, :subscription_tier)";
        $insertStmt = $pdo->prepare($insertSql);
        
        foreach ($sample_artists as $artist) {
            $insertStmt->execute([
                'name' => $artist['name'],
                'bio' => $artist['bio'],
                'image' => $artist['image'],
                'genre' => $artist['genre'],
                'location' => $artist['location'],
                'featured' => $artist['featured'],
                'verified' => $artist['verified'],
                'subscription_tier' => $artist['subscription_tier']
            ]);
        }
        
        echo "Sample artists added successfully!";
    }
    
    // Insert sample admin user if the users table is empty
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    if ($userCount == 0) {
        // Create admin user
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $adminSql = "INSERT INTO users (username, email, password, full_name, role, account_status, email_verified) 
                    VALUES ('admin', 'admin@sursawakhasi.com', :password, 'System Administrator', 'admin', 'active', 1)";
        $adminStmt = $pdo->prepare($adminSql);
        $adminStmt->execute(['password' => $password_hash]);
        
        // Create moderator user
        $password_hash = password_hash('moderator123', PASSWORD_DEFAULT);
        $modSql = "INSERT INTO users (username, email, password, full_name, role, account_status, email_verified) 
                  VALUES ('moderator', 'moderator@sursawakhasi.com', :password, 'Content Moderator', 'moderator', 'active', 1)";
        $modStmt = $pdo->prepare($modSql);
        $modStmt->execute(['password' => $password_hash]);
        
        echo "Sample users added successfully!";
    }
    
    echo "All artist and user tables created successfully!";
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
