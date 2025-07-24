<?php
// This is a redirect file to handle the incorrect URL format
// Redirect from artist_chat.php to artist-chat-room.php

// Get the room ID from the URL
$room_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Redirect to the correct URL
if ($room_id > 0) {
    header("Location: artist-chat-room.php?id=$room_id");
} else {
    header("Location: artist-chats.php");
}
exit;
?>
