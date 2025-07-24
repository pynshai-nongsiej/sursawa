<?php
// This file refreshes the user's subscription status on each page load
// Include it in header.php or other common files

if (isset($_SESSION['user_id'])) {
    // Get the user's current subscription status from the database
    try {
        $userId = $_SESSION['user_id'];
        $isActive = false;
        
        // Check user table first
        $stmt = $pdo->prepare("SELECT subscription_status, is_premium FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && isset($user['subscription_status']) && $user['subscription_status'] === 'active') {
            $isActive = true;
        } else if ($user && isset($user['is_premium']) && $user['is_premium'] == 1) {
            $isActive = true;
        }
        
        // Check subscriptions table
        try {
            $subStmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions 
                                   WHERE user_id = ? AND status = 'active'");
            $subStmt->execute([$userId]);
            if ($subStmt->fetchColumn() > 0) {
                $isActive = true;
                
                // Update user record if needed
                if ($user && (!isset($user['subscription_status']) || $user['subscription_status'] !== 'active' || 
                    !isset($user['is_premium']) || $user['is_premium'] != 1)) {
                    $updateStmt = $pdo->prepare("UPDATE users 
                                            SET subscription_status = 'active', is_premium = 1 
                                            WHERE id = ?");
                    $updateStmt->execute([$userId]);
                }
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist
        }
        
        // Check user_subscriptions table
        try {
            $userSubStmt = $pdo->prepare("SELECT COUNT(*) FROM user_subscriptions 
                                        WHERE user_id = ? AND status = 'active'");
            $userSubStmt->execute([$userId]);
            if ($userSubStmt->fetchColumn() > 0) {
                $isActive = true;
                
                // Update user record if needed
                if ($user && (!isset($user['subscription_status']) || $user['subscription_status'] !== 'active' || 
                    !isset($user['is_premium']) || $user['is_premium'] != 1)) {
                    $updateStmt = $pdo->prepare("UPDATE users 
                                            SET subscription_status = 'active', is_premium = 1 
                                            WHERE id = ?");
                    $updateStmt->execute([$userId]);
                }
            }
        } catch (PDOException $e) {
            // Ignore if table doesn't exist
        }
        
        // Check for cancelled subscriptions and update user status if needed
        if (!$isActive && ($user['subscription_status'] === 'active' || $user['is_premium'] == 1)) {
            // User has no active subscriptions but status is still active - update it
            $updateStmt = $pdo->prepare("UPDATE users 
                                    SET subscription_status = 'cancelled', is_premium = 0 
                                    WHERE id = ?");
            $updateStmt->execute([$userId]);
        }
        
        // Update session variable
        $_SESSION['user_premium'] = $isActive;
        
    } catch (PDOException $e) {
        // Log error but continue
        error_log('Error refreshing subscription status: ' . $e->getMessage());
    }
}
