<?php
// Start session
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database configuration
require_once '../db/config.php';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: admin_dashboard.php?error=invalid_id');
    exit;
}

// Get the lyrics ID
$id = (int)$_GET['id'];

try {
    // Prepare and execute delete query
    $sql = "DELETE FROM lyrics WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    
    // Check if any row was affected
    if ($stmt->rowCount() > 0) {
        header('Location: admin_dashboard.php?status=deleted');
    } else {
        header('Location: admin_dashboard.php?error=not_found');
    }
    exit;
} catch (PDOException $e) {
    error_log("Error deleting lyrics: " . $e->getMessage());
    header('Location: admin_dashboard.php?error=database');
    exit;
}
?>
