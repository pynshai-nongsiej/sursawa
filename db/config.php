<?php
/**
 * Database Configuration
 * 
 * This file contains the database connection settings.
 * Update these values according to your database setup.
 */

// Database credentials
$db_host = 'localhost';     // Database host
$db_name = 'u357014403_sursawa_db';     // Database name
$db_user = 'u357014403_sursawa_user';          // Database username (default for local MySQL on Mac)
$db_pass = 'Sursawa@2025';              // Database password (empty by default for local MySQL on Mac)

// Create database connection
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Use UTF-8 encoding
    $pdo->exec("SET NAMES utf8mb4");
    
} catch(PDOException $e) {
    // Log the error and display a user-friendly message
    error_log("Connection failed: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.");
}

/**
 * Function to check if the lyrics table exists
 * If not, it creates the table
 */
function ensureTableExists($pdo) {
    try {
        $tableExists = $pdo->query("SHOW TABLES LIKE 'lyrics'")->rowCount() > 0;
        
        if (!$tableExists) {
            $sql = "CREATE TABLE lyrics (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                artist VARCHAR(255) NOT NULL,
                album VARCHAR(255),
                language VARCHAR(100),
                lyrics TEXT NOT NULL,
                date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            
            $pdo->exec($sql);
        }
    } catch(PDOException $e) {
        error_log("Table creation failed: " . $e->getMessage());
        die("Database setup failed. Please contact the administrator.");
    }
}

// Ensure the lyrics table exists
ensureTableExists($pdo);
?>
