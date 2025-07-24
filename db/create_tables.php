<?php
// Include database configuration
require_once 'config.php';

// Create password_resets table
try {
    $sql = file_get_contents(__DIR__ . '/create_password_resets_table.sql');
    $pdo->exec($sql);
    echo "Password resets table created successfully!\n";
} catch (PDOException $e) {
    echo "Error creating password_resets table: " . $e->getMessage() . "\n";
}

// Create user_preferences table
try {
    $sql = file_get_contents(__DIR__ . '/create_user_preferences_table.sql');
    $pdo->exec($sql);
    echo "User preferences table created successfully!\n";
} catch (PDOException $e) {
    echo "Error creating user_preferences table: " . $e->getMessage() . "\n";
}
