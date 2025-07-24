<?php
// Script to rename the handler files
$oldFiles = [
    'artist_handler.php' => 'artist_handler_old.php',
    'news_handler.php' => 'news_handler_old.php'
];

$newFiles = [
    'artist_handler_new.php' => 'artist_handler.php',
    'news_handler_new.php' => 'news_handler.php'
];

// Rename old files first
foreach ($oldFiles as $oldFile => $backup) {
    if (file_exists($oldFile)) {
        rename($oldFile, $backup);
        echo "Renamed $oldFile to $backup<br>";
    }
}

// Rename new files
foreach ($newFiles as $newFile => $target) {
    if (file_exists($newFile)) {
        rename($newFile, $target);
        echo "Renamed $newFile to $target<br>";
    }
}

echo "Handler files updated successfully!";
?>
