<?php
// Include database configuration
require_once 'config.php';

try {
    // Read and execute the SQL file
    $sql = file_get_contents('create_user_agreements_table.sql');
    $pdo->exec($sql);
    
    echo "User agreements table created successfully!\n";
} catch (PDOException $e) {
    echo "Error creating user agreements table: " . $e->getMessage() . "\n";
}
?>
