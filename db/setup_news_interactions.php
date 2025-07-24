<?php
// Include database configuration
require_once 'config.php';

try {
    // Check if news table exists, if not create it
    $check_news_table = $pdo->query("SHOW TABLES LIKE 'news'");
    if ($check_news_table->rowCount() === 0) {
        // Create news table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS news (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                content TEXT NOT NULL,
                image VARCHAR(255),
                date_published DATE NOT NULL,
                author VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        echo "News table created successfully.\n";
    }
    
    // Create news_likes table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news_likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_like (user_id, article_id),
            FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
        )
    ");
    
    // Create news_shares table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news_shares (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            platform VARCHAR(20) NOT NULL,
            user_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
        )
    ");
    
    // Create news_views table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news_views (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            user_id INT NULL,
            ip_address VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE
        )
    ");
    
    echo "News interactions tables created successfully.\n";
    
} catch (PDOException $e) {
    echo "Error setting up news interactions tables: " . $e->getMessage() . "\n";
}
?>
