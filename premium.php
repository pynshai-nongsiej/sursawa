<?php
// This is a redirect file to handle the incorrect URL format
// Redirect from premium.php to subscription.php

// Get any query parameters
$query_string = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';

// Redirect to the correct URL
header("Location: subscription.php" . $query_string);
exit;
?>
