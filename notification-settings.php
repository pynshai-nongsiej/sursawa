<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit;
}

// Get user information
$user_id = $_SESSION['user_id'];

// Fetch current notification settings
try {
    $stmt = $pdo->prepare("SELECT email_notifications, news_updates, artist_updates, password_changes FROM user_preferences WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $preferences = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no preferences exist yet, create default settings
    if (!$preferences) {
        $preferences = [
            'email_notifications' => 1,
            'news_updates' => 1,
            'artist_updates' => 1,
            'password_changes' => 1
        ];
        
        // Insert default preferences
        $stmt = $pdo->prepare("
            INSERT INTO user_preferences 
            (user_id, email_notifications, news_updates, artist_updates, password_changes, created_at, updated_at) 
            VALUES (:user_id, 1, 1, 1, 1, NOW(), NOW())
        ");
        $stmt->execute(['user_id' => $user_id]);
    }
} catch (PDOException $e) {
    error_log("Error fetching notification preferences: " . $e->getMessage());
    $error_message = "An error occurred while loading your notification preferences. Please try again later.";
    $preferences = [
        'email_notifications' => 1,
        'news_updates' => 1,
        'artist_updates' => 1,
        'password_changes' => 1
    ];
}

// Process notification settings update if form submitted
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notifications'])) {
    // Get values from form (checkboxes will be set to 1 if checked, otherwise 0)
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $news_updates = isset($_POST['news_updates']) ? 1 : 0;
    $artist_updates = isset($_POST['artist_updates']) ? 1 : 0;
    $password_changes = isset($_POST['password_changes']) ? 1 : 0;
    
    try {
        // Update notification preferences
        $stmt = $pdo->prepare("
            UPDATE user_preferences 
            SET 
                email_notifications = :email_notifications,
                news_updates = :news_updates,
                artist_updates = :artist_updates,
                password_changes = :password_changes,
                updated_at = NOW()
            WHERE user_id = :user_id
        ");
        
        $stmt->execute([
            'email_notifications' => $email_notifications,
            'news_updates' => $news_updates,
            'artist_updates' => $artist_updates,
            'password_changes' => $password_changes,
            'user_id' => $user_id
        ]);
        
        // Update local preferences variable to reflect changes
        $preferences = [
            'email_notifications' => $email_notifications,
            'news_updates' => $news_updates,
            'artist_updates' => $artist_updates,
            'password_changes' => $password_changes
        ];
        
        $success_message = "Notification preferences updated successfully!";
    } catch (PDOException $e) {
        error_log("Error updating notification preferences: " . $e->getMessage());
        $error_message = "An error occurred while updating your notification preferences. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Notification Settings - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        /* Page transition animations */
        .page-transition {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #4EC9D3;
            z-index: 9999;
            transform: translateY(100%);
            transition: transform 0.7s cubic-bezier(0.65, 0, 0.35, 1);
        }
        
        .page-transition.active {
            transform: translateY(0);
        }
        
        .page-transition.exit {
            transform: translateY(-100%);
        }
        
        /* Original styles */
        .hover-invert:hover {
            background-color: #4EC9D3;
            color: white;
            border-color: white;
        }
        .hover-invert:hover span {
            color: white;
        }
        .social-icon:hover {
            transform: scale(1.1);
            filter: brightness(1.2);
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        
        /* Form styles */
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .glass-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        /* Toggle switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #e2e8f0;
            transition: .4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #4EC9D3;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(24px);
        }
        
        /* Blob decorations */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
            opacity: 0.4;
        }
        
        .blob-1 {
            background: rgba(78, 201, 211, 0.3);
            width: 400px;
            height: 400px;
            top: -100px;
            right: -100px;
            animation: float 8s ease-in-out infinite;
        }
        
        .blob-2 {
            background: rgba(78, 201, 211, 0.2);
            width: 300px;
            height: 300px;
            bottom: -50px;
            left: -50px;
            animation: float 10s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0% { transform: translate(0px, 0px); }
            50% { transform: translate(20px, 20px); }
            100% { transform: translate(0px, 0px); }
        }
        
        /* Animations */
        .fade-in-up {
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-b from-sky-50 to-slate-100">
    <!-- Page transition element -->
    <div class="page-transition"></div>
    
    <!-- Decorative blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    
    <!-- Universal Navbar -->
    <?php include 'components/universal_navbar.php'; ?>
    
    <div class="container mx-auto px-4 py-12 relative z-10">
        <!-- Header section -->
        <div class="relative mb-10 fade-in-up" style="animation-delay: 0.1s;">
            <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-16 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
            <h1 class="text-3xl font-bold text-center mb-3 text-slate-800">Notification Settings</h1>
            <p class="text-center text-slate-600 max-w-xl mx-auto">Manage your email notification preferences to control what updates you receive from Sursawa Khasi.</p>
        </div>
        
        <!-- Main content -->
        <div class="max-w-lg mx-auto fade-in-up" style="animation-delay: 0.3s;">
            <div class="glass-card p-8">
                <?php if (!empty($success_message)): ?>
                    <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded mb-6 flex items-start">
                        <span class="material-icons text-green-500 mr-2">check_circle</span>
                        <span><?php echo $success_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded mb-6 flex items-start">
                        <span class="material-icons text-red-500 mr-2">error</span>
                        <span><?php echo $error_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>" class="space-y-6">
                    <div class="border-b border-slate-200 pb-6">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center">
                                <span class="material-icons text-[#4EC9D3] mr-2">notifications</span>
                                <h3 class="font-medium text-slate-800">Email Notifications</h3>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="email_notifications" <?php echo $preferences['email_notifications'] ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <p class="text-sm text-slate-600">Enable or disable all email notifications from Sursawa Khasi</p>
                    </div>
                    
                    <div class="space-y-4">
                        <h3 class="font-medium text-slate-800 mb-2">Notification Types</h3>
                        
                        <div class="flex items-center justify-between p-4 bg-white rounded-lg">
                            <div>
                                <h4 class="font-medium text-slate-700">News Updates</h4>
                                <p class="text-sm text-slate-500">Receive updates about new features and announcements</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="news_updates" <?php echo $preferences['news_updates'] ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-white rounded-lg">
                            <div>
                                <h4 class="font-medium text-slate-700">Artist Updates</h4>
                                <p class="text-sm text-slate-500">Receive updates about artists you follow</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="artist_updates" <?php echo $preferences['artist_updates'] ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-white rounded-lg">
                            <div>
                                <h4 class="font-medium text-slate-700">Security Notifications</h4>
                                <p class="text-sm text-slate-500">Receive notifications about password changes and account security</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="password_changes" <?php echo $preferences['password_changes'] ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between pt-4">
                        <a href="profile.php" class="text-slate-600 hover:text-slate-800 flex items-center transition-all duration-300">
                            <span class="material-icons text-sm mr-1">arrow_back</span>
                            <span>Back to Profile</span>
                        </a>
                        <button type="submit" name="update_notifications" class="px-6 py-2 bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-medium rounded-md transition-all duration-300 flex items-center">
                            <span class="material-icons text-sm mr-1">save</span>
                            <span>Save Preferences</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
    // Page transition effect
    document.addEventListener('DOMContentLoaded', function() {
        const transition = document.querySelector('.page-transition');
        transition.classList.add('active');
        
        setTimeout(() => {
            transition.classList.remove('active');
        }, 500);
        
        // Handle links for page transitions
        document.querySelectorAll('a').forEach(link => {
            // Only apply to internal links
            if (link.href.startsWith(window.location.origin) && !link.dataset.noTransition) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = this.href;
                    
                    // Trigger exit animation
                    transition.classList.add('exit');
                    
                    // Navigate after animation completes
                    setTimeout(() => {
                        window.location.href = target;
                    }, 500);
                });
            }
        });
    });
    </script>
</body>
</html>
