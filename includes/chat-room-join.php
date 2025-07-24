<?php
// Make sure we have the required variables and database connection
if (!isset($pdo) || !isset($room_id) || !isset($room)) {
    echo '<div class="p-4 bg-red-100 text-red-800 rounded">Error: Missing required variables</div>';
    return;
}

// Get the user's membership status for this room
$membership_status = 'none';
$is_admin = false;

if (isset($_SESSION['user_id'])) {
    try {
        // Check if the chat_room_members table exists
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE() 
            AND table_name = 'chat_room_members'
        ");
        $stmt->execute();
        $table_exists = (bool)$stmt->fetchColumn();
        
        if ($table_exists) {
            // Check if the status column exists
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM information_schema.columns 
                WHERE table_schema = DATABASE() 
                AND table_name = 'chat_room_members' 
                AND column_name = 'status'
            ");
            $stmt->execute();
            $status_exists = (bool)$stmt->fetchColumn();
            
            if ($status_exists) {
                $stmt = $pdo->prepare("
                    SELECT status 
                    FROM chat_room_members 
                    WHERE room_id = ? AND user_id = ?
                ");
                $stmt->execute([$room_id, $_SESSION['user_id']]);
                $member = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($member) {
                    $membership_status = $member['status'];
                    $is_admin = $membership_status === 'admin';
                }
            } else {
                // Fallback if status column doesn't exist
                $stmt = $pdo->prepare("
                    SELECT 1 
                    FROM chat_room_members 
                    WHERE room_id = ? AND user_id = ?
                ");
                $stmt->execute([$room_id, $_SESSION['user_id']]);
                if ($stmt->fetchColumn()) {
                    $membership_status = 'member';
                }
            }
        }
    } catch (PDOException $e) {
        // Silently handle the error - we'll default to 'none' status
        error_log('Error checking membership status: ' . $e->getMessage());
    }
}

// Initialize variables with defaults
$admins = [];
$member_count = 0;
$online_member_count = 0;
$join_type = 'open'; // Default to open if not set
$premium_only = false; // Default to free group

// Check if user has premium membership
$is_premium_user = false;
if (isset($_SESSION['user_id'])) {
    // Check if premium_users table exists
    try {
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
            $stmt->execute([$_SESSION['user_id']]);
            $is_premium_user = (bool)$stmt->fetchColumn();
        }
    } catch (PDOException $e) {
        // Log error but continue with default value
        error_log('Error checking premium status: ' . $e->getMessage());
    }
}

try {
    // Check if the table and status column exist before querying
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM information_schema.columns 
        WHERE table_schema = DATABASE() 
        AND table_name = 'chat_room_members' 
        AND column_name = 'status'
    ");
    $stmt->execute();
    $status_exists = (bool)$stmt->fetchColumn();
    
    if ($status_exists) {
        // Get room admins
        $stmt = $pdo->prepare("
            SELECT u.id, COALESCE(u.full_name, u.username) as name, u.profile_image
            FROM chat_room_members crm
            JOIN users u ON crm.user_id = u.id
            WHERE crm.room_id = ? AND crm.status = 'admin'
            LIMIT 5
        ");
        $stmt->execute([$room_id]);
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get member count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM chat_room_members 
            WHERE room_id = ? AND status IN ('member', 'admin')
        ");
        $stmt->execute([$room_id]);
        $member_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Get online member count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM chat_room_members 
            WHERE room_id = ? AND status IN ('member', 'admin') AND is_online = 1
        ");
        $stmt->execute([$room_id]);
        $online_member_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } else {
        // Fallback queries without status column
        // Get member count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM chat_room_members 
            WHERE room_id = ?
        ");
        $stmt->execute([$room_id]);
        $member_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Get online member count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM chat_room_members 
            WHERE room_id = ? AND is_online = 1
        ");
        $stmt->execute([$room_id]);
        $online_member_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    // Check if join_type column exists in chat_rooms
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM information_schema.columns 
        WHERE table_schema = DATABASE() 
        AND table_name = 'chat_rooms' 
        AND column_name = 'join_type'
    ");
    $stmt->execute();
    $join_type_exists = (bool)$stmt->fetchColumn();
    
    if ($join_type_exists && isset($room['join_type'])) {
        $join_type = $room['join_type'];
    }
    
    // Check if premium_only column exists in chat_rooms
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM information_schema.columns 
        WHERE table_schema = DATABASE() 
        AND table_name = 'chat_rooms' 
        AND column_name = 'premium_only'
    ");
    $stmt->execute();
    $premium_exists = (bool)$stmt->fetchColumn();
    
    if ($premium_exists && isset($room['premium_only'])) {
        $premium_only = (bool)$room['premium_only'];
    }
} catch (PDOException $e) {
    // Log error and continue with defaults
    error_log('Error getting chat room data: ' . $e->getMessage());
}
?>

<?php if ($membership_status === 'none' || $membership_status === 'pending'): ?>
    <!-- Join request UI -->
    <div class="flex flex-col items-center justify-center h-full p-8 text-center">
        <div class="w-24 h-24 bg-gray-200 rounded-full mb-4 flex items-center justify-center overflow-hidden">
            <?php if (!empty($room['image'])): ?>
                <img src="uploads/rooms/<?php echo htmlspecialchars($room['image']); ?>" alt="<?php echo htmlspecialchars($room['name']); ?>" class="w-full h-full object-cover">
            <?php else: ?>
                <span class="material-icons text-gray-400 text-5xl">group</span>
            <?php endif; ?>
        </div>
        
        <h2 class="text-2xl font-bold mb-2"><?php echo htmlspecialchars($room['name']); ?></h2>
        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($room['description']); ?></p>
        
        <div class="flex items-center text-sm text-gray-500 mb-6">
            <span class="material-icons mr-1" style="font-size: 1rem;">people</span>
            <span><?php echo $member_count; ?> members</span>
            <span class="mx-2">•</span>
            <span><?php echo $online_member_count; ?> online</span>
        </div>
        
        <div class="flex flex-wrap justify-center gap-2 mb-6">
            <?php foreach ($admins as $admin): ?>
                <div class="flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full overflow-hidden bg-gray-200">
                        <?php if (!empty($admin['profile_image'])): ?>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($admin['profile_image']); ?>" alt="<?php echo htmlspecialchars($admin['name']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="material-icons text-gray-400">person</span>
                        <?php endif; ?>
                    </div>
                    <span class="text-xs mt-1"><?php echo htmlspecialchars($admin['name']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($membership_status === 'none'): ?>
            <?php if ($premium_only && !$is_premium_user): ?>
                <!-- Premium group but user doesn't have premium membership -->
                <div class="bg-yellow-100 text-yellow-800 rounded-lg p-4 mb-4 flex items-center">
                    <span class="material-icons mr-2">star</span>
                    <span>This is a premium group</span>
                </div>
                
                <a href="premium.php" class="bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white rounded-full px-6 py-2 flex items-center justify-center mb-2">
                    <span class="material-icons mr-2">workspace_premium</span> Upgrade to Premium
                </a>
                
                <p class="text-sm text-gray-600 text-center mt-2">Premium membership required to join this group</p>
                
            <?php else: ?>
                <?php if ($join_type === 'open'): ?>
                    <form method="post" action="chat-room.php?id=<?php echo $room_id; ?>&action=join">
                        <button type="submit" name="join" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white rounded-full px-6 py-2 flex items-center">
                            <span class="material-icons mr-2">group_add</span> Join Now
                        </button>
                    </form>
                <?php elseif ($join_type === 'approval'): ?>
                    <form method="post" action="chat-room.php?id=<?php echo $room_id; ?>&action=request">
                        <button type="submit" name="request" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white rounded-full px-6 py-2 flex items-center">
                            <span class="material-icons mr-2">send</span> Request to Join
                        </button>
                    </form>
                <?php else: ?>
                    <div class="bg-gray-200 text-gray-600 rounded-full px-6 py-2 flex items-center">
                        <span class="material-icons mr-2">lock</span> Invite Only
                    </div>
                <?php endif; ?>
                
                <?php if ($premium_only): ?>
                <div class="mt-2 flex items-center justify-center text-sm text-amber-600">
                    <span class="material-icons mr-1" style="font-size: 1rem;">star</span> Premium Group
                </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php elseif ($membership_status === 'pending'): ?>
            <div class="bg-yellow-100 text-yellow-800 rounded-full px-6 py-2 flex items-center">
                <span class="material-icons mr-2">hourglass_empty</span> Join Request Pending
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
