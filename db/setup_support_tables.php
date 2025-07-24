<?php
// Include database configuration
require_once 'config.php';

try {
    // Read the SQL file
    $sql = file_get_contents(__DIR__ . '/create_support_tickets_table.sql');
    
    // Execute the SQL commands
    $pdo->exec($sql);
    
    echo "Support tables created successfully!";
} catch (PDOException $e) {
    die("Error creating support tables: " . $e->getMessage());
}
?>
