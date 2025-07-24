<?php
/**
 * Profile Helper Functions
 * Handles file uploads and activity logging for user profiles
 */

/**
 * Upload a profile picture
 * 
 * @param array $file The $_FILES array element for the uploaded file
 * @param int $user_id The ID of the user
 * @param PDO $pdo Database connection
 * @return array Result with status and message/filename
 */
function uploadProfilePicture($file, $user_id, $pdo) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 2 * 1024 * 1024; // 2MB
    $upload_dir = 'uploads/profiles/';
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error uploading file.'];
    }
    
    // Validate file type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $file_type = $finfo->file($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.'];
    }
    
    // Validate file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File is too large. Maximum size is 2MB.'];
    }
    
    // Generate unique filename
    $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
    $destination = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Delete old profile picture if exists
        $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $old_image = $stmt->fetchColumn();
        
        if ($old_image && file_exists($old_image)) {
            unlink($old_image);
        }
        
        // Update database
        $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        if ($stmt->execute([$destination, $user_id])) {
            return ['success' => true, 'filename' => $destination];
        }
    }
    
    return ['success' => false, 'message' => 'Failed to upload file. Please try again.'];
}

/**
 * Log user activity
 * 
 * @param int $user_id The ID of the user
 * @param string $activity_type Type of activity (e.g., 'profile_update', 'login')
 * @param string $description Description of the activity
 * @param PDO $pdo Database connection
 * @return bool True on success, false on failure
 */
function logActivity($user_id, $activity_type, $description, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_activity_logs 
            (user_id, activity_type, description, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        return $stmt->execute([$user_id, $activity_type, $description, $ip, $user_agent]);
    } catch (PDOException $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user activity logs
 * 
 * @param int $user_id The ID of the user
 * @param int $limit Number of logs to return (default: 10)
 * @param PDO $pdo Database connection
 * @return array Array of activity logs
 */
function getUserActivityLogs($user_id, $limit = 10, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM user_activity_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        
        $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching activity logs: " . $e->getMessage());
        return [];
    }
}

/**
 * Format activity log date
 * 
 * @param string $date Database datetime string
 * @return string Formatted date string
 */
function formatActivityDate($date) {
    $timestamp = strtotime($date);
    return date('M j, Y \a\t g:i A', $timestamp);
}

/**
 * Format activity description with icons
 * 
 * @param string $activity_type Type of activity
 * @param string $description Activity description
 * @return string HTML for the activity item
 */
function formatActivityItem($activity_type, $description, $date) {
    $icons = [
        'profile_update' => 'edit',
        'login' => 'login',
        'password_change' => 'lock',
        'premium_upgrade' => 'star',
        'default' => 'info'
    ];
    
    $icon = $icons[$activity_type] ?? $icons['default'];
    $formatted_date = formatActivityDate($date);
    
    return "
        <div class='flex items-start py-3 border-b border-slate-200 last:border-0'>
            <span class='material-icons mr-3 text-slate-400'>$icon</span>
            <div class='flex-1'>
                <p class='text-slate-700'>$description</p>
                <p class='text-sm text-slate-500'>$formatted_date</p>
            </div>
        </div>
    ";
}
