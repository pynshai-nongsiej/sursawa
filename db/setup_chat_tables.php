<?php
/**
 * Database Setup Script for Chat System
 * 
 * This script creates the necessary tables for the chat system:
 * - users: Stores user account information
 * - chat_rooms: Stores information about different chat rooms
 * - chat_messages: Stores all chat messages
 * - user_room_memberships: Tracks user membership in chat rooms
 */

// Include database configuration
require_once 'config.php';

try {
    // Read SQL file content
    $sql = file_get_contents('create_users_table.sql');
    
    // Execute SQL statements
    $pdo->exec($sql);
    
    echo "Chat database tables created successfully!";
    echo "<br><br>Tables created:";
    echo "<ul>";
    echo "<li>users</li>";
    echo "<li>chat_rooms</li>";
    echo "<li>chat_messages</li>";
    echo "<li>user_room_memberships</li>";
    echo "</ul>";
    
    // Create a test admin user
    $admin_name = "Admin";
    $admin_email = "admin@sursawakhasi.com";
    $admin_password = password_hash("admin123", PASSWORD_DEFAULT);
    
    // Check if admin user already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$admin_email]);
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert admin user
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_premium, created_at) VALUES (?, ?, ?, 1, NOW())");
        $stmt->execute([$admin_name, $admin_email, $admin_password]);
        echo "<br><br>Test admin user created:";
        echo "<ul>";
        echo "<li>Email: admin@sursawakhasi.com</li>";
        echo "<li>Password: admin123</li>";
        echo "</ul>";
        echo "<p><strong>Note:</strong> This is a test account. Please change the password or remove it in production.</p>";
    } else {
        echo "<br><br>Admin user already exists.";
    }
    
    echo "<br><br><a href='../index.php'>Return to homepage</a>";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>
