<?php
// Start session
session_start();

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to home page or specified redirect
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index';
header("Location: {$redirect}.php");
exit;
?>
