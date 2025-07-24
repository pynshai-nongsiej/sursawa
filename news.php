<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Get latest news articles
try {
    // Check if the news table exists
    $tableExists = false;
    try {
        $checkTable = $pdo->query("SHOW TABLES LIKE 'news'");
        $tableExists = ($checkTable->rowCount() > 0);
    } catch (PDOException $e) {
        $tableExists = false;
    }
    
    if ($tableExists) {
        // Get articles from the database
        $sql = "SELECT n.*, u.username as author_name 
                FROM news n 
                LEFT JOIN users u ON n.user_id = u.id 
                WHERE n.status = 'published' 
                ORDER BY n.created_at DESC 
                LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $news_articles = $stmt->fetchAll();
        
        // If no articles found, show message
        if (empty($news_articles)) {
            $_SESSION['info_message'] = "No news articles found.";
        }
    } else {
        // News table doesn't exist, throw exception to use sample data
        throw new PDOException("News table not found");
    }
} catch (PDOException $e) {
    // Set empty news articles array if database query fails
    $news_articles = [];
    
    // Store error message in session for display
    $_SESSION['error_message'] = "Could not retrieve news articles: " . $e->getMessage();
}

// Get featured news (top article)
$featured_news = !empty($news_articles) ? $news_articles[0] : null;
// Get remaining news
$regular_news = !empty($news_articles) ? array_slice($news_articles, 1) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0" name="viewport"/>
    <title>News - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&family=Spline+Sans%3Awght%40400%3B500%3B700&family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link rel="stylesheet" href="components/navbar_styles.css">
    <style>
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
        
        .featured-news {
            background: rgba(78, 201, 211, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(78, 201, 211, 0.2);
        }
        
        .news-date {
            color: #4EC9D3;
            font-weight: 500;
        }
        
        .news-author {
            color: #666;
            font-style: italic;
        }
        
        .news-tag {
            background: linear-gradient(135deg, rgba(78, 201, 211, 0.8), rgba(58, 184, 196, 0.9));
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            display: inline-block;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 2px 10px rgba(78, 201, 211, 0.2);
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
        
        /* Staggered animation for news cards */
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
    <!-- Page transition element -->
    <div class="page-transition"></div>
    
    <!-- Include universal navbar -->
    <?php include 'components/universal_navbar.php'; ?>
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-center mb-8 text-gray-800 animate-fade-in">Latest Music News</h1>
        
        <!-- Featured News -->
        <?php if ($featured_news): ?>
        <div class="glassmorphism featured-news p-6 mb-10 animate-fade-in">
            <div class="flex flex-col md:flex-row gap-6">
                <div class="md:w-1/2">
                    <img src="<?php echo !empty($featured_news['image']) ? $featured_news['image'] : 'https://via.placeholder.com/600x400?text=Sursawa+Khasi+News'; ?>" 
                         alt="<?php echo htmlspecialchars($featured_news['title']); ?>" 
                         class="w-full h-auto rounded-lg shadow-md object-cover" 
                         style="max-height: 400px;">
                </div>
                <div class="md:w-1/2">
                    <span class="news-tag mb-2">Featured</span>
                    <h2 class="text-2xl font-bold mb-3"><?php echo htmlspecialchars($featured_news['title']); ?></h2>
                    <div class="text-gray-700 mb-4">
                        <?php 
                        // Display a summary of the content (first 300 characters)
                        $content = strip_tags($featured_news['content']);
                        echo htmlspecialchars(substr($content, 0, 300)) . (strlen($content) > 300 ? '...' : '');
                        ?>
                    </div>
                    <div class="flex items-center justify-between mt-4">
                        <span class="news-date"><?php echo date('F j, Y', strtotime($featured_news['date_published'])); ?></span>
                        <span class="news-author">By <?php echo htmlspecialchars($featured_news['author']); ?></span>
                    </div>
                    <a href="news_detail.php?id=<?php echo $featured_news['id']; ?>" class="inline-block mt-4 bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-4 rounded-lg transition duration-300">
                        Read More
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- News Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 stagger-animation">
            <?php foreach ($regular_news as $article): ?>
            <div class="glassmorphism animate-fade-in">
                <img src="<?php echo !empty($article['image']) ? $article['image'] : 'https://via.placeholder.com/400x250?text=Sursawa+Khasi+News'; ?>" 
                     alt="<?php echo htmlspecialchars($article['title']); ?>" 
                     class="w-full h-48 object-cover">
                <div class="p-4">
                    <h3 class="text-xl font-semibold mb-2"><?php echo htmlspecialchars($article['title']); ?></h3>
                    <p class="text-gray-600 mb-4 line-clamp-3"><?php echo substr(strip_tags($article['content']), 0, 150) . '...'; ?></p>
                    <div class="flex items-center mt-4 text-sm text-gray-600">
                        <span class="news-date"><?php echo date('F j, Y', strtotime($article['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- If no news articles found -->
            <?php if (empty($regular_news)): ?>
            <div class="col-span-3 text-center py-10">
                <p class="text-gray-500">No news articles found at the moment. Please check back later.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Newsletter Signup -->
        <div class="glassmorphism p-6 mt-10 animate-float">
            <div class="text-center">
                <h3 class="text-2xl font-bold mb-2">Stay Updated</h3>
                <p class="text-gray-600 mb-4">Subscribe to our newsletter for the latest Khasi music news and updates.</p>
                <form class="flex flex-col sm:flex-row gap-2 max-w-lg mx-auto">
                    <input type="email" class="flex-1 rounded-lg border-gray-300 bg-white/70 backdrop-blur-sm focus:border-sky-500 focus:ring-1 focus:ring-sky-500" placeholder="Your email address">
                    <button type="submit" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Include footer with glassmorphism theme -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Animation for staggered elements
        document.addEventListener('DOMContentLoaded', function() {
            const staggerItems = document.querySelectorAll('.stagger-animation > *');
            staggerItems.forEach(item => {
                item.style.opacity = 1;
            });
        });
    </script>
</body>
</html>
