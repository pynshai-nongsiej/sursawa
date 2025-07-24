<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Get news article ID from URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get the news article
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
        // Get article from the database with author information
        $sql = "SELECT n.*, u.username as author_name 
                FROM news n 
                LEFT JOIN users u ON n.user_id = u.id 
                WHERE n.id = :id AND n.status = 'published'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array('id' => $id));
        $article = $stmt->fetch();
        
        if (!$article) {
            $_SESSION['error_message'] = "The requested article was not found or is no longer available.";
            header("Location: news.php");
            exit;
        }
        
        // Format the content with proper HTML if it's not already formatted
        if (strpos($article['content'], '<p>') === false) {
            // Convert plain text to HTML paragraphs
            $article['content'] = '<p>' . str_replace("\n\n", '</p><p>', $article['content']) . '</p>';
        }
        
        // Record view if not already viewed in this session
        try {
            if (!isset($_SESSION['viewed_articles']) || !in_array($id, $_SESSION['viewed_articles'])) {
                // Add to viewed articles in session
                if (!isset($_SESSION['viewed_articles'])) {
                    $_SESSION['viewed_articles'] = array();
                }
                array_push($_SESSION['viewed_articles'], $id);
                
                // Check if news_views table exists
                $viewsTableExists = false;
                $checkViewsTable = $pdo->query("SHOW TABLES LIKE 'news_views'");
                $viewsTableExists = ($checkViewsTable->rowCount() > 0);
                
                if ($viewsTableExists) {
                    // Record view in database
                    $view_sql = "INSERT INTO news_views (article_id, user_id, ip_address) VALUES (:article_id, :user_id, :ip_address)";
                    $view_stmt = $pdo->prepare($view_sql);
                    $view_params = array(
                        'article_id' => $id,
                        'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
                        'ip_address' => $_SERVER['REMOTE_ADDR']
                    );
                    $view_stmt->execute($view_params);
                }
            }
        } catch (PDOException $e) {
            // Silently fail if view recording fails
        }
        
        // Get like count if likes table exists
        try {
            $likesTableExists = false;
            $checkLikesTable = $pdo->query("SHOW TABLES LIKE 'news_likes'");
            $likesTableExists = ($checkLikesTable->rowCount() > 0);
            
            if ($likesTableExists) {
                $like_sql = "SELECT COUNT(*) as like_count FROM news_likes WHERE article_id = :article_id";
                $like_stmt = $pdo->prepare($like_sql);
                $like_stmt->execute(array('article_id' => $id));
                $like_count = $like_stmt->fetch(PDO::FETCH_ASSOC)['like_count'];
                
                // Check if current user has liked this article
                $user_liked = false;
                if (isset($_SESSION['user_id'])) {
                    // Check if user has liked this article
                    $user_id = $_SESSION['user_id'];
                    $user_like_sql = "SELECT COUNT(*) FROM news_likes WHERE article_id = ? AND user_id = ?";
                    $user_like_stmt = $pdo->prepare($user_like_sql);
                    $user_like_stmt->bindParam(1, $id, PDO::PARAM_INT);
                    $user_like_stmt->bindParam(2, $user_id, PDO::PARAM_INT);
                    $user_like_stmt->execute();
                    $user_liked = ($user_like_stmt->fetchColumn() > 0);
                }
            } else {
                $like_count = 0;
                $user_liked = false;
            }
        } catch (PDOException $e) {
            $like_count = 0;
            $user_liked = false;
        }
        
        // Get comment count if comments table exists
        try {
            $commentsTableExists = false;
            $checkCommentsTable = $pdo->query("SHOW TABLES LIKE 'news_comments'");
            $commentsTableExists = ($checkCommentsTable->rowCount() > 0);
            
            if ($commentsTableExists) {
                $comment_sql = "SELECT COUNT(*) as comment_count FROM news_comments WHERE article_id = :article_id AND status = 'approved'";
                $comment_stmt = $pdo->prepare($comment_sql);
                $comment_stmt->execute(array('article_id' => $id));
                $comment_count = $comment_stmt->fetch(PDO::FETCH_ASSOC)['comment_count'];
                
                // Get the latest comments
                $latest_comments_sql = "SELECT id, author_name, comment, created_at, parent_id FROM news_comments WHERE article_id = :article_id AND status = 'approved' AND parent_id IS NULL ORDER BY created_at DESC LIMIT 5";
                $latest_comments_stmt = $pdo->prepare($latest_comments_sql);
                $latest_comments_stmt->execute(array('article_id' => $id));
                $latest_comments = $latest_comments_stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $comment_count = 0;
                $latest_comments = array();
            }
        } catch (PDOException $e) {
            $comment_count = 0;
            $latest_comments = array();
        }
    } else {
        // News table doesn't exist, throw exception to use sample data
        throw new PDOException("News table not found");
    }
} catch (PDOException $e) {
    // If article not found or database error, redirect to news page
    $_SESSION['error_message'] = "Article not found or database error: " . $e->getMessage();
    header("Location: news.php");
    exit;

}
include 'components/header.php';
// Get related news (based on date published, excluding current article)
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
        $sql = "SELECT id, title, image, date_published FROM news WHERE id != :id ORDER BY date_published DESC LIMIT 3";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array('id' => $id));
        $related_news = $stmt->fetchAll();
    } else {
        // If news table doesn't exist, set empty related news
        $related_news = array();
    }
} catch (PDOException $e) {
    // If error occurs, set empty related news
    $related_news = array();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($article['title']); ?> - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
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
        
        .article-content {
            line-height: 1.8;
        }
        
        .article-content p {
            margin-bottom: 1.5rem;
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
        
        /* Staggered animation for related news */
        .stagger-animation > * {
            opacity: 0;
            animation: fadeIn 0.5s ease-in-out forwards;
        }
        
        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.2s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.3s; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100">
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <div class="mb-6">
            <a href="news.php" class="inline-flex items-center text-sky-600 hover:text-sky-800 transition-colors">
                <span class="material-icons text-sm mr-1">arrow_back</span>
                Back to News
            </a>
        </div>
        
        <!-- Article Header -->
        <div class="glassmorphism p-6 mb-8 animate-fade-in">
            <div class="flex flex-col md:flex-row gap-6">
                <div class="md:w-1/2">
                    <img src="<?php echo !empty($article['image']) ? $article['image'] : 'https://via.placeholder.com/800x500?text=Sursawa+Khasi+News'; ?>" 
                         alt="<?php echo htmlspecialchars($article['title']); ?>" 
                         class="w-full h-auto rounded-lg shadow-md object-cover" 
                         style="max-height: 500px;">
                </div>
                <div class="md:w-1/2">
                    <span class="news-tag mb-2">Article</span>
                    <h1 class="text-3xl font-bold mb-4"><?php echo htmlspecialchars($article['title']); ?></h1>
                    <div class="flex items-center justify-between mt-4 mb-6">
                        <span class="news-date"><?php echo date('F j, Y', strtotime($article['date_published'])); ?></span>
                        <span class="news-author">By <?php echo htmlspecialchars($article['author']); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Article Content -->
        <div class="glassmorphism p-8 mb-10 animate-fade-in">
            <div class="article-content">
                <?php 
                // Display the content - it should already be properly formatted with <p> tags
                echo $article['content'];
                ?>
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
        
        // Toast notification function
        function showToast(message) {
            // Check if a toast container already exists
            let toastContainer = document.getElementById('toast-container');
            
            // If not, create one
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'fixed bottom-4 right-4 z-50';
                document.body.appendChild(toastContainer);
            }
            
            // Create the toast element
            const toast = document.createElement('div');
            toast.className = 'glassmorphism bg-white/80 text-gray-800 px-4 py-2 rounded-lg shadow-lg mb-2 transform transition-all duration-300 translate-y-full opacity-0';
            toast.textContent = message;
            
            // Add it to the container
            toastContainer.appendChild(toast);
            
            // Trigger animation to show the toast
            setTimeout(() => {
                toast.classList.remove('translate-y-full', 'opacity-0');
            }, 10);
            
            // Remove the toast after 3 seconds
            setTimeout(() => {
                toast.classList.add('translate-y-full', 'opacity-0');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>
