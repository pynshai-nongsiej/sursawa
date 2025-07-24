<?php
// Start session at the very beginning
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];

// Initialize session variables if not set
if ($is_logged_in) {
    if (!isset($_SESSION['user_premium'])) {
        $_SESSION['user_premium'] = false;
    }
    if (!isset($_SESSION['user_name'])) {
        $_SESSION['user_name'] = 'User';
    }
}

// Get artist ID from URL parameter
$artist_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// If no artist ID is provided, redirect to artist chats page
if ($artist_id === 0) {
    header('Location: artist-chats.php');
    exit;
}

// Handle follow/unfollow action before any output
if ($is_logged_in && isset($_POST['action']) && ($_POST['action'] === 'follow' || $_POST['action'] === 'unfollow')) {
    try {
        if ($_POST['action'] === 'follow') {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO artist_follows (user_id, artist_id, created_at) 
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], $artist_id]);
        } else {
            $stmt = $pdo->prepare("
                DELETE FROM artist_follows 
                WHERE user_id = ? AND artist_id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $artist_id]);
        }
        
        // Redirect to avoid form resubmission
        header("Location: artist-detail.php?id=$artist_id");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Initialize variables
$artist = null;
$rooms = [];
$latest_news = [];
$is_following = false;

// Set page title
$page_title = "Artist Details | Sursawa Khasi";

// Include header after all possible redirects
include 'components/header.php';

try {
    // Get artist details
    $stmt = $pdo->prepare("
        SELECT * FROM artists WHERE id = ?
    ");
    $stmt->execute([$artist_id]);
    $artist = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$artist) {
        // Artist not found
        header('Location: artist-chats.php');
        exit;
    }
    
    // Get artist's chat rooms
    $stmt = $pdo->prepare("
        SELECT * FROM artist_chat_rooms 
        WHERE artist_id = ? 
        ORDER BY premium_only ASC, name ASC
    ");
    $stmt->execute([$artist_id]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get latest news about this artist
    if ($pdo->query("SHOW TABLES LIKE 'news'")->rowCount() > 0) {
        // Check if the news table has an artist_id column
        $columns = $pdo->query("SHOW COLUMNS FROM news")->fetchAll(PDO::FETCH_COLUMN);
        
        if (in_array('artist_id', $columns)) {
            // If there's an artist_id column, use it
            $stmt = $pdo->prepare("
                SELECT * FROM news 
                WHERE artist_id = ? 
                ORDER BY created_at DESC 
                LIMIT 3
            ");
            $stmt->execute([$artist_id]);
        } else {
            // Otherwise, just get the latest news
            $stmt = $pdo->prepare("
                SELECT * FROM news 
                ORDER BY created_at DESC 
                LIMIT 3
            ");
            $stmt->execute();
        }
        $latest_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Check if the logged-in user is following this artist
    if ($is_logged_in) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM artist_follows 
            WHERE user_id = ? AND artist_id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $artist_id]);
        $is_following = $stmt->fetchColumn() > 0;
    }
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Function to format social media links
function formatSocialLinks($links) {
    if (empty($links)) return [];
    
    $links_array = json_decode($links, true);
    if (!$links_array) {
        // If not valid JSON, try to parse as comma-separated list
        $links_array = explode(',', $links);
        $formatted = [];
        foreach ($links_array as $link) {
            $link = trim($link);
            if (empty($link)) continue;
            
            $platform = 'link';
            if (strpos($link, 'facebook') !== false) $platform = 'facebook';
            if (strpos($link, 'instagram') !== false) $platform = 'instagram';
            if (strpos($link, 'twitter') !== false || strpos($link, 'x.com') !== false) $platform = 'twitter';
            if (strpos($link, 'youtube') !== false) $platform = 'youtube';
            if (strpos($link, 'spotify') !== false) $platform = 'spotify';
            if (strpos($link, 'soundcloud') !== false) $platform = 'music_note';
            
            $formatted[] = [
                'platform' => $platform,
                'url' => $link
            ];
        }
        return $formatted;
    }
    
    return $links_array;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($artist['name']); ?> - Sursawa Khasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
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
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .glassmorphism:hover {
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .artist-header {
            height: 300px;
            background-size: cover;
            background-position: center;
            position: relative;
            border-radius: 12px 12px 0 0;
            overflow: hidden;
        }
        
        .artist-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.7));
            z-index: 1;
        }
        
        .artist-header-content {
            position: relative;
            z-index: 2;
        }
        
        .verified-badge {
            color: #4EC9D3;
        }
        
        .premium-badge {
            background-color: rgba(0, 0, 0, 0.5);
            color: #FFD700;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 4px;
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .premium-tag {
            background-color: rgba(255, 215, 0, 0.1);
            color: #FFD700;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .chat-room-card {
            transition: all 0.2s ease;
        }
        
        .chat-room-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .chat-room-card.premium {
            border-left: 3px solid #FFD700;
        }
        
        .btn-primary {
            background-color: #4EC9D3;
            color: white;
            transition: all 0.2s ease;
        }
        
        .btn-primary:hover {
            background-color: #3ab8c4;
        }
        
        .btn-outline {
            border: 1px solid #4EC9D3;
            color: #4EC9D3;
            transition: all 0.2s ease;
        }
        
        .btn-outline:hover {
            background-color: rgba(78, 201, 211, 0.1);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-in-out forwards;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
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
        
        /* Footer styling fixes */
        footer.relative {
            position: relative;
            background-color: #4EC9D3;
            margin-top: 4rem;
        }
        
        footer .absolute.inset-0 {
            background: linear-gradient(to bottom, rgba(78, 201, 211, 0.8), rgba(58, 184, 196, 0.9));
        }
        
        /* Ensure the wave decoration is visible */
        footer .absolute.top-0 svg {
            display: block;
            width: 100%;
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100">
    <!-- Universal Navbar -->
    <div class="container mx-auto px-4 py-8">
        <div class="flex items-center mb-6">
            <a href="artist-chats.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] flex items-center mr-4">
                <span class="material-icons mr-1">arrow_back</span> Back to Artist Chats
            </a>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <div class="glassmorphism animate-fade-in mb-8">
            <!-- Artist header -->
            <div class="artist-header" style="background-image: url('https://source.unsplash.com/random/1200x600?music&sig=<?php echo $artist['id']; ?>');">
                <div class="artist-header-content flex items-end h-full p-6">
                    <div class="flex items-center">
                        <div class="w-24 h-24 rounded-full bg-cover bg-center border-4 border-white mr-4" 
                             style="background-image: url('https://source.unsplash.com/random/200x200?portrait&sig=<?php echo $artist['id']; ?>');">
                        </div>
                        <div class="text-white">
                            <h1 class="text-3xl font-bold flex items-center">
                                <?php echo htmlspecialchars($artist['name']); ?>
                                <?php if ($artist['verified']): ?>
                                <span class="verified-badge ml-2">
                                    <span class="material-icons">verified</span>
                                </span>
                                <?php endif; ?>
                            </h1>
                            <p class="text-white/80"><?php echo htmlspecialchars($artist['genre'] ?? 'Khasi Music'); ?></p>
                        </div>
                    </div>
                </div>
                <?php if ($artist['verified']): ?>
                <div class="premium-badge flex items-center">
                    <span class="material-icons mr-1" style="font-size: 14px;">verified</span> Verified Artist
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Artist details -->
            <div class="p-6">
                <div class="flex flex-wrap md:flex-nowrap gap-8">
                    <!-- Left column -->
                    <div class="w-full md:w-2/3">
                        <div class="mb-6">
                            <h2 class="text-xl font-bold mb-3">About</h2>
                            <p class="text-gray-700">
                                <?php echo nl2br(htmlspecialchars($artist['bio'] ?? 'No biography available.')); ?>
                            </p>
                        </div>
                        
                        <?php if (!empty($latest_news)): ?>
                        <div class="mb-6">
                            <h2 class="text-xl font-bold mb-3">Latest News</h2>
                            <div class="space-y-4">
                                <?php foreach ($latest_news as $news): ?>
                                <div class="bg-white p-4 rounded-lg shadow-sm">
                                    <h3 class="font-bold"><?php echo htmlspecialchars($news['title']); ?></h3>
                                    <p class="text-sm text-gray-500 mb-2"><?php echo date('F j, Y', strtotime($news['created_at'])); ?></p>
                                    <div class="text-gray-700"><?php echo substr(strip_tags($news['content']), 0, 150) . '...'; ?></div>
                                    <a href="news_detail.php?id=<?php echo $news['id']; ?>" class="text-[#4EC9D3] hover:text-[#3ab8c4] text-sm font-medium mt-2 inline-block">Read More</a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Right column -->
                    <div class="w-full md:w-1/3">
                        <div class="mb-6">
                            <div class="flex justify-between items-center mb-3">
                                <h2 class="text-xl font-bold">Connect</h2>
                                <?php if ($is_logged_in): ?>
                                <form method="post" action="artist-detail.php?id=<?php echo $artist_id; ?>">
                                    <?php if ($is_following): ?>
                                    <input type="hidden" name="action" value="unfollow">
                                    <button type="submit" class="btn-outline py-1 px-3 rounded-lg text-xs font-medium flex items-center">
                                        <span class="material-icons mr-1" style="font-size: 14px;">person_remove</span> Unfollow
                                    </button>
                                    <?php else: ?>
                                    <input type="hidden" name="action" value="follow">
                                    <button type="submit" class="btn-primary py-1 px-3 rounded-lg text-xs font-medium flex items-center">
                                        <span class="material-icons mr-1" style="font-size: 14px;">person_add</span> Follow
                                    </button>
                                    <?php endif; ?>
                                </form>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($artist['location'])): ?>
                            <div class="flex items-center mb-2 text-gray-700">
                                <span class="material-icons mr-2 text-gray-500" style="font-size: 18px;">location_on</span>
                                <?php echo htmlspecialchars($artist['location']); ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($artist['website'])): ?>
                            <div class="flex items-center mb-2">
                                <span class="material-icons mr-2 text-gray-500" style="font-size: 18px;">language</span>
                                <a href="<?php echo htmlspecialchars($artist['website']); ?>" target="_blank" class="text-[#4EC9D3] hover:text-[#3ab8c4]">
                                    <?php echo htmlspecialchars(preg_replace('#^https?://#', '', $artist['website'])); ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($artist['contact_email'])): ?>
                            <div class="flex items-center mb-2">
                                <span class="material-icons mr-2 text-gray-500" style="font-size: 18px;">email</span>
                                <a href="mailto:<?php echo htmlspecialchars($artist['contact_email']); ?>" class="text-[#4EC9D3] hover:text-[#3ab8c4]">
                                    <?php echo htmlspecialchars($artist['contact_email']); ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php 
                            $social_links = formatSocialLinks($artist['social_media_links'] ?? '');
                            if (!empty($social_links)): 
                            ?>
                            <div class="flex items-center mt-4 space-x-3">
                                <?php foreach ($social_links as $link): ?>
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-gray-500 hover:text-[#4EC9D3]">
                                    <span class="material-icons"><?php echo $link['platform']; ?></span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-6">
                            <h2 class="text-xl font-bold mb-3">Chat Rooms</h2>
                            <?php if (empty($rooms)): ?>
                            <p class="text-gray-500">No chat rooms available.</p>
                            <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($rooms as $room): ?>
                                <div class="chat-room-card <?php echo $room['premium_only'] ? 'premium' : ''; ?> bg-white p-3 rounded-lg">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h5 class="font-medium text-gray-800"><?php echo htmlspecialchars($room['name']); ?></h5>
                                            <?php if ($room['premium_only']): ?>
                                            <span class="premium-tag flex items-center" style="width: fit-content;">
                                                <span class="material-icons mr-1" style="font-size: 10px;">star</span> Premium
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$room['premium_only'] || ($room['premium_only'] && $is_premium)): ?>
                                        <a href="artist-chat-room.php?id=<?php echo $room['id']; ?>" class="btn-primary py-1 px-3 rounded-lg text-xs font-medium">Join</a>
                                        <?php else: ?>
                                        <a href="subscription.php" class="btn-outline py-1 px-3 rounded-lg text-xs font-medium">Upgrade</a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($room['description'])): ?>
                                    <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($room['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include footer with glassmorphism theme -->
    <?php include 'components/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Apply staggered animation to elements
        const staggerContainers = document.querySelectorAll('.stagger-animation');
        staggerContainers.forEach(container => {
            const children = container.children;
            for (let i = 0; i < children.length; i++) {
                children[i].style.animationDelay = `${0.1 * (i + 1)}s`;
            }
        });
    });
    </script>
</body>
</html>
