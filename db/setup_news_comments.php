<?php
// Include database configuration
require_once 'config.php';

try {
    // Create news_comments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            user_id INT NULL,
            author_name VARCHAR(100) NOT NULL,
            author_email VARCHAR(255) NULL,
            comment TEXT NOT NULL,
            status ENUM('pending', 'approved', 'spam') DEFAULT 'pending',
            parent_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (article_id) REFERENCES news(id) ON DELETE CASCADE,
            FOREIGN KEY (parent_id) REFERENCES news_comments(id) ON DELETE SET NULL
        )
    ");
    
    echo "News comments table created successfully.\n";
    
} catch (PDOException $e) {
    echo "Error setting up news comments table: " . $e->getMessage() . "\n";
}
?>
