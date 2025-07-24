<?php
/**
 * Chat Moderation Helper Functions
 * 
 * This file contains functions for chat moderation, including:
 * - Banned word filtering
 * - Message flagging
 * - User ban checking
 */

/**
 * Check if a user is banned from chat system or specific room
 *
 * @param PDO $pdo Database connection
 * @param int $user_id User ID to check
 * @param int|null $room_id Room ID to check (null for global ban check)
 * @return array Ban information with keys: is_banned, reason, expires_at
 */
function checkUserBan($pdo, $user_id, $room_id = null) {
    $result = [
        'is_banned' => false,
        'reason' => '',
        'expires_at' => null
    ];
    
    try {
        // Check if chat_banned_users table exists
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE() 
            AND table_name = 'chat_banned_users'
        ");
        $stmt->execute();
        $banned_table_exists = (bool)$stmt->fetchColumn();
        
        if (!$banned_table_exists) {
            return $result;
        }
        
        // Build query to check for bans
        if ($room_id === null) {
            // Check for global ban
            $stmt = $pdo->prepare("
                SELECT reason, expires_at 
                FROM chat_banned_users 
                WHERE user_id = ? AND room_id IS NULL 
                AND (expires_at IS NULL OR expires_at > NOW())
            ");
            $stmt->execute([$user_id]);
        } else {
            // Check for room-specific or global ban
            $stmt = $pdo->prepare("
                SELECT reason, expires_at 
                FROM chat_banned_users 
                WHERE user_id = ? AND (room_id IS NULL OR room_id = ?) 
                AND (expires_at IS NULL OR expires_at > NOW())
            ");
            $stmt->execute([$user_id, $room_id]);
        }
        
        $ban_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ban_data) {
            $result['is_banned'] = true;
            $result['reason'] = $ban_data['reason'] ?? 'Violation of community guidelines';
            $result['expires_at'] = $ban_data['expires_at'];
        }
    } catch (PDOException $e) {
        // Log error but continue with default values
        error_log('Error checking ban status: ' . $e->getMessage());
    }
    
    return $result;
}

/**
 * Filter message for banned words
 *
 * @param PDO $pdo Database connection
 * @param string $message Original message
 * @param int|null $room_id Room ID (null for global banned words only)
 * @return array Result with keys: filtered_message, is_blocked, blocked_words
 */
function filterBannedWords($pdo, $message, $room_id = null) {
    $result = [
        'filtered_message' => $message,
        'is_blocked' => false,
        'blocked_words' => []
    ];
    
    try {
        // Check if chat_banned_words table exists
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE() 
            AND table_name = 'chat_banned_words'
        ");
        $stmt->execute();
        $banned_words_table_exists = (bool)$stmt->fetchColumn();
        
        if (!$banned_words_table_exists) {
            return $result;
        }
        
        // Get banned words (global and room-specific)
        if ($room_id === null) {
            // Only global banned words
            $stmt = $pdo->prepare("
                SELECT word, replacement 
                FROM chat_banned_words 
                WHERE room_id IS NULL
            ");
            $stmt->execute();
        } else {
            // Global and room-specific banned words
            $stmt = $pdo->prepare("
                SELECT word, replacement 
                FROM chat_banned_words 
                WHERE room_id IS NULL OR room_id = ?
            ");
            $stmt->execute([$room_id]);
        }
        
        $banned_words = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($banned_words)) {
            return $result;
        }
        
        $filtered_message = $message;
        $blocked_words = [];
        
        foreach ($banned_words as $banned) {
            $word = $banned['word'];
            $replacement = $banned['replacement'];
            
            // Use case-insensitive regex to find the word
            $pattern = '/\\b' . preg_quote($word, '/') . '\\b/i';
            
            if (preg_match($pattern, $message)) {
                // Add to blocked words list
                $blocked_words[] = $word;
                
                // If replacement is null, block the entire message
                if ($replacement === null) {
                    $result['is_blocked'] = true;
                } else {
                    // Replace the word with the replacement
                    $filtered_message = preg_replace($pattern, $replacement, $filtered_message);
                }
            }
        }
        
        $result['filtered_message'] = $filtered_message;
        $result['blocked_words'] = $blocked_words;
        
    } catch (PDOException $e) {
        // Log error but continue with original message
        error_log('Error filtering banned words: ' . $e->getMessage());
    }
    
    return $result;
}

/**
 * Flag a message for moderation
 *
 * @param PDO $pdo Database connection
 * @param int $message_id Message ID to flag
 * @param int|null $user_id User ID flagging the message (null for system flag)
 * @param string $reason Reason for flagging
 * @return bool Success status
 */
function flagMessage($pdo, $message_id, $user_id = null, $reason = 'Inappropriate content') {
    try {
        // Check if chat_flagged_messages table exists
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE() 
            AND table_name = 'chat_flagged_messages'
        ");
        $stmt->execute();
        $flagged_table_exists = (bool)$stmt->fetchColumn();
        
        if (!$flagged_table_exists) {
            return false;
        }
        
        // Insert flag record
        $stmt = $pdo->prepare("
            INSERT INTO chat_flagged_messages 
            (message_id, flagged_by, reason, status, flagged_at) 
            VALUES (?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$message_id, $user_id, $reason]);
        
        // Log the action
        $stmt = $pdo->prepare("
            INSERT INTO chat_moderation_logs 
            (action, performed_by, target_message_id, details, performed_at) 
            VALUES ('flag_message', ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $message_id, "Message flagged: $reason"]);
        
        return true;
    } catch (PDOException $e) {
        // Log error
        error_log('Error flagging message: ' . $e->getMessage());
        return false;
    }
}

/**
 * Check if user has premium membership
 *
 * @param PDO $pdo Database connection
 * @param int $user_id User ID to check
 * @return bool True if user has premium membership
 */
function checkPremiumStatus($pdo, $user_id) {
    try {
        // First check if subscription_status column exists in users table
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM information_schema.columns 
            WHERE table_schema = DATABASE() 
            AND table_name = 'users'
            AND column_name = 'subscription_status'
        ");
        $stmt->execute();
        $subscription_status_exists = (bool)$stmt->fetchColumn();
        
        if ($subscription_status_exists) {
            // Check subscription_status in users table
            $stmt = $pdo->prepare("
                SELECT subscription_status FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$user_id]);
            $status = $stmt->fetchColumn();
            return ($status === 'active');
        } else {
            // Fall back to premium_users table if it exists
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM information_schema.tables 
                WHERE table_schema = DATABASE() 
                AND table_name = 'premium_users'
            ");
            $stmt->execute();
            $premium_table_exists = (bool)$stmt->fetchColumn();
            
            if ($premium_table_exists) {
                // Check if user has premium membership
                $stmt = $pdo->prepare("
                    SELECT 1 FROM premium_users 
                    WHERE user_id = ? AND expiry_date > NOW()
                ");
                $stmt->execute([$user_id]);
                return (bool)$stmt->fetchColumn();
            } else {
                // If no premium system exists, check for a session flag (temporary solution)
                return isset($_SESSION['is_premium']) && $_SESSION['is_premium'];
            }
        }
    } catch (PDOException $e) {
        // Log error but continue with default value
        error_log('Error checking premium status: ' . $e->getMessage());
        return false;
    }
}
