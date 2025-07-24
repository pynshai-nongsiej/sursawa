<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Start session at the very beginning
session_start();

// Set page title
$page_title = "Artist Chat Rooms | Sursawa Khasi";

// Include database configuration
require_once 'db/config.php';

// Include moderation functions
require_once 'includes/chat-moderation.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];

// If not logged in, redirect to login page with artist-chats as the redirect target
if (!$is_logged_in && !isset($_GET['preview'])) {
    header('Location: login.php?redirect=artist-chats');
    exit;
}

// Initialize variables
$is_banned = false;
$ban_reason = '';
$ban_expiry = null;

// Check if user is banned (using moderation helper function)
if ($is_logged_in) {
    $ban_info = checkUserBan($pdo, $_SESSION['user_id']);
    $is_banned = $ban_info['is_banned'];
    $ban_reason = $ban_info['reason'];
    $ban_expiry = $ban_info['expires_at'];
    
    // Check premium status
    $is_premium = checkPremiumStatus($pdo, $_SESSION['user_id']);
}

// Set page title
$page_title = "Artist Chats - Sursawa Khasi";

// Include header after all possible redirects
include 'components/header.php';

// Fetch artists with chat rooms
try {
    $stmt = $pdo->query("
        SELECT a.*, 
               COUNT(DISTINCT acr.id) as total_rooms,
               COUNT(DISTINCT CASE WHEN acr.premium_only = 0 THEN acr.id END) as free_rooms,
               COUNT(DISTINCT CASE WHEN acr.premium_only = 1 THEN acr.id END) as premium_rooms
        FROM artists a
        LEFT JOIN artist_chat_rooms acr ON a.id = acr.artist_id
        GROUP BY a.id
        ORDER BY a.featured DESC, a.name ASC
    ");
    $artists = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get featured artists
    $featured_artists = array_filter($artists, function($artist) {
        return $artist['featured'] == 1;
    });
    
    // Get regular artists
    $regular_artists = array_filter($artists, function($artist) {
        return $artist['featured'] == 0;
    });
    
    // Get all chat rooms from all artists
    $stmt = $pdo->query("SELECT acr.*, a.name as artist_name, a.verified 
                        FROM artist_chat_rooms acr 
                        JOIN artists a ON acr.artist_id = a.id 
                        WHERE acr.is_active = 1 
                        ORDER BY acr.premium_only ASC, acr.name ASC");
    $artist_chat_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $artists = [];
    $featured_artists = [];
    $regular_artists = [];
}

// Check if user has an active subscription
$has_active_subscription = false;
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM user_subscriptions 
            WHERE user_id = ? AND end_date > NOW() AND payment_status = 'completed'
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $has_active_subscription = $stmt->fetchColumn() > 0;
        
        // Update session variable
        $_SESSION['user_premium'] = $has_active_subscription;
        $is_premium = $has_active_subscription;
    } catch (PDOException $e) {
        // Silently fail and assume no subscription
    }
}

// Get notification counts if available
$notifications = [];
if ($is_logged_in) {
    try {
        // Check if notification table exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables 
                              WHERE table_schema = DATABASE() 
                              AND table_name = 'artist_chat_notifications'");
        $stmt->execute();
        $notifications_table_exists = (bool)$stmt->fetchColumn();
        
        if ($notifications_table_exists) {
            // Get unread notifications for each room
            $stmt = $pdo->prepare("SELECT room_id, COUNT(*) as count 
                                  FROM artist_chat_notifications 
                                  WHERE user_id = ? AND is_read = 0 
                                  GROUP BY room_id");
            $stmt->execute([$_SESSION['user_id']]);
            $notification_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($notification_data as $notification) {
                $notifications[$notification['room_id']] = $notification['count'];
            }
        }
    } catch (PDOException $e) {
        // Log error but continue with empty array
        error_log('Error fetching notifications: ' . $e->getMessage());
    }
}

// Function to get notification count for a room
function getNotificationCount($room_id, $notifications) {
    return isset($notifications[$room_id]) ? $notifications[$room_id] : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Artist Chats - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        /* Fix for navbar blur effect */
        header.sticky {
            -webkit-backdrop-filter: blur(16px) !important;
            backdrop-filter: blur(16px) !important;
            background-color: rgba(255, 255, 255, 0.85) !important;
        }
        
        /* Add padding to prevent content from being hidden under the navbar */
        .container {
            padding-top: 1rem;
        }
        
        body {
            font-family: 'Noto Sans', sans-serif;
            background-color: #f0f4f8;
            color: #333;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(100, 200, 255, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(100, 200, 255, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.05) 0%, transparent 100%);
            background-attachment: fixed;
        }
        
        /* Glassmorphism Card Styles */
        .glassmorphism {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.15);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .glassmorphism:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .artist-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
            transition: all 0.5s ease;
        }
        
        .glass-card:hover .artist-image {
            transform: scale(1.05);
        }
        
        .artist-image::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 50%;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.7), transparent);
        }
        
        .premium-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 215, 0, 0.8);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
            box-shadow: 0 2px 10px rgba(255, 215, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        
        .premium-badge:hover {
            background: rgba(255, 215, 0, 0.9);
            transform: scale(1.05);
        }
        
        .verified-badge {
            display: inline-flex;
            align-items: center;
            color: #4EC9D3;
            font-size: 14px;
            margin-left: 5px;
            text-shadow: 0 0 10px rgba(78, 201, 211, 0.3);
        }
        
        .chat-room-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            margin-bottom: 8px;
            overflow: hidden;
        }
        
        .chat-room-card:hover {
            transform: translateX(5px);
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(78, 201, 211, 0.3);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .chat-room-card.premium {
            border-left: 4px solid rgba(255, 215, 0, 0.7);
        }
        
        .premium-tag {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.8), rgba(255, 165, 0, 0.8));
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes floatAnimation {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        @keyframes pulseGlow {
            0% { box-shadow: 0 0 0 0 rgba(78, 201, 211, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(78, 201, 211, 0); }
            100% { box-shadow: 0 0 0 0 rgba(78, 201, 211, 0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }
        
        .animate-float {
            animation: floatAnimation 6s ease-in-out infinite;
        }
        
        .animate-pulse-glow {
            animation: pulseGlow 2s infinite;
        }
        
        .stagger-animation > * {
            opacity: 0;
            animation: fadeIn 0.5s ease-in-out forwards;
        }
        
        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.2s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.3s; }
        .stagger-animation > *:nth-child(4) { animation-delay: 0.4s; }
        .stagger-animation > *:nth-child(5) { animation-delay: 0.5s; }
        .stagger-animation > *:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100">

    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-center mb-2 text-gray-800 animate-fade-in">Artist Chat Rooms</h1>
        <p class="text-center text-gray-600 mb-8 animate-fade-in">Connect directly with your favorite Khasi artists</p>
        
        <?php if (!$is_logged_in && isset($_GET['preview'])): ?>
        <!-- Login prompt for preview mode -->
        <div class="bg-white rounded-xl p-6 shadow-lg mb-10 animate-fade-in">
            <div class="text-center">
                <div class="text-6xl text-[#4EC9D3] mb-4"><i class="material-icons" style="font-size: 4rem;">people</i></div>
                <h2 class="text-2xl font-bold mb-3">Connect with Khasi Artists</h2>
                <p class="text-gray-700 mb-6">Sign in to access artist chat rooms and connect with your favorite musicians.</p>
                <div class="flex justify-center gap-4">
                    <a href="login.php?redirect=artist-chats" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                        Sign In
                    </a>
                    <a href="register.php?redirect=artist-chats" class="bg-white hover:bg-gray-100 text-[#4EC9D3] border border-[#4EC9D3] font-semibold py-2 px-6 rounded-lg transition duration-300">
                        Create Account
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($is_logged_in && !$is_premium): ?>
        <!-- Premium upgrade prompt -->
        <div class="bg-gradient-to-r from-yellow-50 to-amber-50 rounded-xl p-6 shadow-lg mb-10 border border-yellow-200 animate-fade-in">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="mb-4 md:mb-0 md:mr-6">
                    <h2 class="text-2xl font-bold mb-2 text-amber-800">Upgrade to Premium</h2>
                    <p class="text-amber-700 mb-2">Get exclusive access to premium artist chat rooms and connect directly with your favorite musicians.</p>
                    <ul class="text-amber-700 text-sm mb-4">
                        <li class="flex items-center mb-1"><span class="material-icons text-yellow-600 mr-2 text-sm">check_circle</span> Access to all premium artist chats</li>
                        <li class="flex items-center mb-1"><span class="material-icons text-yellow-600 mr-2 text-sm">check_circle</span> Ad-free experience</li>
                        <li class="flex items-center"><span class="material-icons text-yellow-600 mr-2 text-sm">check_circle</span> Exclusive content and early access</li>
                    </ul>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="subscription.php?plan=1" class="bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-white font-semibold py-2 px-6 rounded-lg transition duration-300 text-center">
                        Get Premium
                    </a>
                    <a href="#all-artists" class="bg-white hover:bg-gray-100 text-amber-600 border border-amber-300 font-semibold py-2 px-6 rounded-lg transition duration-300 text-center">
                        Continue with Free Access
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Featured Artists -->
        <?php if (!empty($featured_artists)): ?>
        <div class="mb-12">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">Featured Artists</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 stagger-animation">
                <?php foreach ($featured_artists as $artist): ?>
                <div class="glassmorphism animate-fade-in">
                    <div class="artist-image" style="background-image: url('https://source.unsplash.com/random/400x300?music&sig=<?php echo $artist['id']; ?>');">
                        <?php if ($artist['verified']): ?>
                        <div class="premium-badge flex items-center">
                            <span class="material-icons mr-1" style="font-size: 14px;">verified</span> Verified Artist
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold mb-2 flex items-center">
                            <?php echo htmlspecialchars($artist['name']); ?>
                            <?php if ($artist['verified']): ?>
                            <span class="verified-badge ml-2">
                                <span class="material-icons" style="font-size: 16px;">verified</span>
                            </span>
                            <?php endif; ?>
                        </h3>
                        <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($artist['bio'], 0, 100)) . '...'; ?></p>
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                <span class="mr-3"><?php echo $artist['free_rooms']; ?> Free Rooms</span>
                                <span><?php echo $artist['premium_rooms']; ?> Premium Rooms</span>
                            </div>
                            <a href="artist-detail.php?id=<?php echo $artist['id']; ?>" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm">View Profile</a>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-6 py-4">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3">Chat Rooms:</h4>
                        <?php
                        try {
                            $stmt = $pdo->prepare("SELECT * FROM artist_chat_rooms WHERE artist_id = ? ORDER BY premium_only ASC, name ASC LIMIT 3");
                            $stmt->execute([$artist['id']]);
                            $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach ($rooms as $room):
                        ?>
                        <div class="chat-room-card <?php echo $room['premium_only'] ? 'premium' : ''; ?> bg-white p-3 rounded-lg mb-2 shadow-sm">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h5 class="font-medium text-gray-800"><?php echo htmlspecialchars($room['name']); ?></h5>
                                    <?php if ($room['premium_only']): ?>
                                    <span class="premium-tag flex items-center" style="width: fit-content;">
                                        <span class="material-icons mr-1" style="font-size: 10px;">star</span> Premium
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?php echo $room['premium_only'] && !$is_premium ? 'subscription.php' : 'artist-chat-room.php?id=' . $room['id']; ?>" 
                                   class="<?php echo $room['premium_only'] && !$is_premium ? 'bg-gray-300 cursor-not-allowed' : 'bg-[#4EC9D3] hover:bg-[#3ab8c4]'; ?> text-white text-xs font-medium py-1 px-3 rounded-full"
                                   data-room-id="<?php echo $room['id']; ?>">
                                    <?php echo $room['premium_only'] && !$is_premium ? 'Premium Only' : 'Join Chat'; ?>
                                </a>
                            </div>
                        </div>
                        <?php 
                            endforeach;
                            
                            // Show "View All" if there are more rooms
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM artist_chat_rooms WHERE artist_id = ?");
                            $stmt->execute([$artist['id']]);
                            $total_rooms = $stmt->fetchColumn();
                            
                            if ($total_rooms > 3):
                        ?>
                        <div class="text-center mt-2">
                            <a href="artist-detail.php?id=<?php echo $artist['id']; ?>#chat-rooms" class="text-[#4EC9D3] hover:text-[#3ab8c4] text-sm font-medium">
                                View all <?php echo $total_rooms; ?> chat rooms
                            </a>
                        </div>
                        <?php 
                            endif;
                        } catch (PDOException $e) {
                            echo '<p class="text-red-500 text-sm">Error loading chat rooms</p>';
                        }
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- All Artists -->
        <div id="all-artists">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">All Artists</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 stagger-animation">
                <?php foreach ($artists as $artist): ?>
                <div class="bg-white rounded-lg overflow-hidden shadow-md hover:shadow-lg transition-all duration-300">
                    <div class="h-40 bg-cover bg-center" style="background-image: url('https://source.unsplash.com/random/400x300?music&sig=<?php echo $artist['id']; ?>');"></div>
                    <div class="p-4">
                        <h3 class="text-lg font-bold mb-1 flex items-center">
                            <?php echo htmlspecialchars($artist['name']); ?>
                            <?php if ($artist['verified']): ?>
                            <span class="verified-badge ml-1">
                                <span class="material-icons" style="font-size: 14px;">verified</span>
                            </span>
                            <?php endif; ?>
                        </h3>
                        <p class="text-gray-500 text-xs mb-3">
                            <?php echo $artist['free_rooms']; ?> Free • <?php echo $artist['premium_rooms']; ?> Premium
                        </p>
                        <a href="artist-detail.php?id=<?php echo $artist['id']; ?>" class="block w-full bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white text-center py-2 rounded-md text-sm font-medium transition-colors">
                            View Chats
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Premium Benefits -->
        <div class="bg-white rounded-xl p-8 shadow-lg mt-16 animate-fade-in">
            <h2 class="text-2xl font-bold mb-6 text-center">Premium Membership Benefits</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">chat</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Exclusive Chat Access</h3>
                    <p class="text-gray-600">Connect directly with artists in premium-only chat rooms with fewer users and more artist interaction.</p>
                </div>
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">music_note</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Early Access</h3>
                    <p class="text-gray-600">Get early access to new releases, concert tickets, and exclusive behind-the-scenes content.</p>
                </div>
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">star</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Ad-Free Experience</h3>
                    <p class="text-gray-600">Enjoy an ad-free experience across the entire Sursawa Khasi platform.</p>
                </div>
            </div>
            <div class="text-center mt-8">
                <a href="subscription.php" class="bg-gradient-to-r from-yellow-400 to-amber-500 hover:from-yellow-500 hover:to-amber-600 text-white font-bold py-3 px-8 rounded-lg inline-block transition-all duration-300 shadow-md hover:shadow-lg">
                    Become a Premium Member
                </a>
            </div>
        </div>
    </div>
    
    <!-- Include footer with glassmorphism theme -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add animation to elements
            const staggerContainers = document.querySelectorAll('.stagger-animation');
            
            staggerContainers.forEach(container => {
                const children = container.children;
                for (let i = 0; i < children.length; i++) {
                    children[i].style.opacity = '0';
                    children[i].style.animation = `fadeIn 0.5s ease-in-out forwards ${0.1 + (i * 0.1)}s`;
                }
            });
        });
    </script>
</body>
</html>
