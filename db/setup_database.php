<?php
// Include database configuration
require_once 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    
    echo "<h1>Setting up Sursawa Khasi Database</h1>";
    
    // Drop existing tables if they exist (in correct order of dependencies)
    $tables = [
        // First drop tables with foreign keys to other tables
        'artist_chat_messages', 'artist_follows', 'artist_chat_rooms',
        'news_comments', 'news_likes', 'news_shares', 'news_views',
        'chat_messages', 'user_room_memberships', 'chat_rooms',
        'payment_transactions', 'user_subscriptions', 'support_responses', 'support_tickets',
        'lyrics', 'news', 'billing', 'subscription_plans', 'artists', 'users'
    ];
    
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
        echo "<p>Dropped table: $table</p>";
    }
    
    // Create users table
    echo "<h2>Creating Users Table</h2>";
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        profile_image VARCHAR(255),
        bio TEXT,
        role ENUM('user', 'artist', 'admin', 'moderator') DEFAULT 'user',
        account_status ENUM('active', 'suspended', 'banned') DEFAULT 'active',
        subscription_tier ENUM('free', 'premium', 'pro') DEFAULT 'free',
        last_login DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Users table created successfully</p>";
    
    // Create artists table
    echo "<h2>Creating Artists Table</h2>";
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
    echo "<p>Artists table created successfully</p>";
    
    // Create subscription_plans table
    echo "<h2>Creating Subscription Plans Table</h2>";
    $pdo->exec("CREATE TABLE subscription_plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        duration_days INT NOT NULL,
        features TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Subscription plans table created successfully</p>";
    
    // Create billing table
    echo "<h2>Creating Billing Table</h2>";
    $pdo->exec("CREATE TABLE billing (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        currency VARCHAR(3) DEFAULT 'INR',
        payment_method VARCHAR(50),
        payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
        subscription_tier ENUM('free', 'premium', 'pro'),
        transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "<p>Billing table created successfully</p>";
    
    // Create lyrics table
    echo "<h2>Creating Lyrics Table</h2>";
    $pdo->exec("CREATE TABLE lyrics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        artist_id INT,
        artist VARCHAR(100) NOT NULL,
        lyrics_text TEXT NOT NULL,
        album VARCHAR(100),
        year VARCHAR(4),
        language VARCHAR(50) DEFAULT 'khasi',
        genre VARCHAR(50),
        youtube_link VARCHAR(255),
        featured BOOLEAN DEFAULT 0,
        date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE SET NULL
    )");
    echo "<p>Lyrics table created successfully</p>";
    
    // Create news table
    echo "<h2>Creating News Table</h2>";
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
    echo "<p>News table created successfully</p>";
    
    // Create news_views table
    echo "<h2>Creating News Views Table</h2>";
    $pdo->exec("CREATE TABLE news_views (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        ip_address VARCHAR(45),
        view_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>News views table created successfully</p>";
    
    // Create news_likes table
    echo "<h2>Creating News Likes Table</h2>";
    $pdo->exec("CREATE TABLE news_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        ip_address VARCHAR(45),
        like_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>News likes table created successfully</p>";
    
    // Create news_comments table
    echo "<h2>Creating News Comments Table</h2>";
    $pdo->exec("CREATE TABLE news_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        author_name VARCHAR(100) NOT NULL,
        comment TEXT NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>News comments table created successfully</p>";
    
    // Create news_shares table
    echo "<h2>Creating News Shares Table</h2>";
    $pdo->exec("CREATE TABLE news_shares (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT,
        platform VARCHAR(50) NOT NULL,
        share_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>News shares table created successfully</p>";
    
    // Create chat_rooms table
    echo "<h2>Creating Chat Rooms Table</h2>";
    $pdo->exec("CREATE TABLE chat_rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        type ENUM('public', 'private', 'direct') DEFAULT 'public',
        created_by INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Chat rooms table created successfully</p>";
    
    // Create user_room_memberships table
    echo "<h2>Creating User Room Memberships Table</h2>";
    $pdo->exec("CREATE TABLE user_room_memberships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        room_id INT NOT NULL,
        role ENUM('member', 'moderator', 'admin') DEFAULT 'member',
        joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
        UNIQUE KEY (user_id, room_id)
    )");
    echo "<p>User room memberships table created successfully</p>";
    
    // Create chat_messages table
    echo "<h2>Creating Chat Messages Table</h2>";
    $pdo->exec("CREATE TABLE chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_id INT NOT NULL,
        user_id INT,
        message TEXT NOT NULL,
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Chat messages table created successfully</p>";
    
    // Create artist_chat_rooms table
    echo "<h2>Creating Artist Chat Rooms Table</h2>";
    $pdo->exec("CREATE TABLE artist_chat_rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        artist_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE
    )");
    echo "<p>Artist chat rooms table created successfully</p>";
    
    // Create artist_chat_messages table
    echo "<h2>Creating Artist Chat Messages Table</h2>";
    $pdo->exec("CREATE TABLE artist_chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_id INT NOT NULL,
        user_id INT,
        message TEXT NOT NULL,
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (room_id) REFERENCES artist_chat_rooms(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Artist chat messages table created successfully</p>";
    
    // Create artist_follows table
    echo "<h2>Creating Artist Follows Table</h2>";
    $pdo->exec("CREATE TABLE artist_follows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        artist_id INT NOT NULL,
        followed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE,
        UNIQUE KEY (user_id, artist_id)
    )");
    echo "<p>Artist follows table created successfully</p>";
    
    // Create support_tickets table
    echo "<h2>Creating Support Tickets Table</h2>";
    $pdo->exec("CREATE TABLE support_tickets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('open', 'in_progress', 'closed') DEFAULT 'open',
        priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Support tickets table created successfully</p>";
    
    // Create support_responses table
    echo "<h2>Creating Support Responses Table</h2>";
    $pdo->exec("CREATE TABLE support_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id INT NOT NULL,
        user_id INT,
        message TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "<p>Support responses table created successfully</p>";
    
    // Create user_subscriptions table
    echo "<h2>Creating User Subscriptions Table</h2>";
    $pdo->exec("CREATE TABLE user_subscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        plan_id INT NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE CASCADE
    )");
    echo "<p>User subscriptions table created successfully</p>";
    
    // Create payment_transactions table
    echo "<h2>Creating Payment Transactions Table</h2>";
    $pdo->exec("CREATE TABLE payment_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        subscription_id INT,
        amount DECIMAL(10,2) NOT NULL,
        currency VARCHAR(3) DEFAULT 'INR',
        payment_method VARCHAR(50),
        transaction_id VARCHAR(100),
        status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
        transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL
    )");
    echo "<p>Payment transactions table created successfully</p>";
    
    // Insert sample data
    echo "<h2>Inserting Sample Data</h2>";
    
    // Insert admin user
    $pdo->exec("INSERT INTO users (username, email, password, full_name, role) 
                VALUES ('admin', 'admin@sursawakhasi.com', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'Admin User', 'admin')");
    echo "<p>Admin user created successfully</p>";
    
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
    
    // Insert sample lyrics
    $pdo->exec("INSERT INTO lyrics (title, artist_id, artist, lyrics_text, album, year, language, genre, featured) VALUES 
                (1, 'Kynrad', 1, 'Summersalt', 'Lyrics for Kynrad by Summersalt...', 'Kynrad', '2018', 'khasi', 'Rock', 1),
                (2, 'Ïaid Sha Pyrthei', 2, 'Soulmate', 'Lyrics for Ïaid Sha Pyrthei by Soulmate...', 'Shillong', '2019', 'khasi', 'Blues', 1),
                (3, 'Khasi Pride', 3, 'Khasi Bloodz', 'Lyrics for Khasi Pride by Khasi Bloodz...', 'Street Poetry', '2020', 'khasi', 'Hip-Hop', 1)");
    echo "<p>Sample lyrics created successfully</p>";
    
    echo "<h2>Database Setup Completed Successfully!</h2>";
    
} catch (PDOException $e) {
    echo "<h2>Error Setting Up Database</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
