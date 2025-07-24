<?php
/**
 * Database Setup Script for Artists and Subscriptions
 * 
 * This script creates the necessary tables for artist chats and premium subscriptions:
 * - artists: Stores artist information
 * - artist_chat_rooms: Stores information about artist chat rooms
 * - artist_chat_messages: Stores messages in artist chat rooms
 * - subscription_plans: Stores available subscription plans
 * - user_subscriptions: Tracks user subscriptions
 * - payment_transactions: Records payment transactions
 */

// Include database configuration
require_once 'config.php';

try {
    // Read SQL file content
    $sql = file_get_contents('setup_artists_subscriptions.sql');
    
    // Execute SQL statements
    $pdo->exec($sql);
    
    echo "Artists and Subscriptions tables created successfully!";
    echo "<br><br>Tables created:";
    echo "<ul>";
    echo "<li>artists</li>";
    echo "<li>artist_chat_rooms</li>";
    echo "<li>artist_chat_messages</li>";
    echo "<li>subscription_plans</li>";
    echo "<li>user_subscriptions</li>";
    echo "<li>payment_transactions</li>";
    echo "</ul>";
    
    echo "<br><br>Sample data created:";
    echo "<ul>";
    echo "<li>5 artists (Tipriti Kharbangar, Lou Majaw, Khasi Bloodz, Summersalt, Dewdrops)</li>";
    echo "<li>8 artist chat rooms (mix of free and premium)</li>";
    echo "<li>3 subscription plans (Basic Premium, Premium Plus, Annual Premium)</li>";
    echo "</ul>";
    
    echo "<br><br><a href='../index.php'>Return to homepage</a>";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>
