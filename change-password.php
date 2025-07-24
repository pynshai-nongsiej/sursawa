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

include 'components/header.php';
// Get user information
$user_id = $_SESSION['user_id'];

// Process password change if form submitted
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    if (empty($current_password)) {
        $error_message = "Current password is required";
    } elseif (empty($new_password)) {
        $error_message = "New password is required";
    } elseif (strlen($new_password) < 8) {
        $error_message = "New password must be at least 8 characters long";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New passwords do not match";
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :user_id");
            $stmt->execute(['user_id' => $user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($current_password, $user['password'])) {
                $error_message = "Current password is incorrect";
            } else {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET password = :password, updated_at = NOW() 
                    WHERE id = :user_id
                ");
                
                $stmt->execute([
                    'password' => $hashed_password,
                    'user_id' => $user_id
                ]);
                
                $success_message = "Password changed successfully!";
            }
        } catch (PDOException $e) {
            error_log("Error changing password: " . $e->getMessage());
            $error_message = "An error occurred while changing your password. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Change Password - Sursawa Khasi</title>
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
            <h1 class="text-3xl font-bold text-center mb-3 text-slate-800">Change Password</h1>
            <p class="text-center text-slate-600 max-w-xl mx-auto">Update your password to keep your account secure. Your new password should be at least 8 characters long.</p>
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
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="w-full px-4 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" required>
                    </div>
                    
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="w-full px-4 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" minlength="8" required>
                        <p class="mt-1 text-xs text-slate-500">Must be at least 8 characters long</p>
                    </div>
                    
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="w-full px-4 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" minlength="8" required>
                    </div>
                    
                    <div class="flex items-center justify-between pt-4">
                        <a href="profile.php" class="text-slate-600 hover:text-slate-800 flex items-center transition-all duration-300">
                            <span class="material-icons text-sm mr-1">arrow_back</span>
                            <span>Back to Profile</span>
                        </a>
                        <button type="submit" name="change_password" class="px-6 py-2 bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-medium rounded-md transition-all duration-300 flex items-center">
                            <span class="material-icons text-sm mr-1">lock</span>
                            <span>Change Password</span>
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
