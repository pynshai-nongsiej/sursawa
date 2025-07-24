<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';
require_once 'includes/profile_helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit;
}

// Get user information
$user_id = $_SESSION['user_id'];
$is_premium = isset($_SESSION['user_premium']) && $_SESSION['user_premium'];

// Initialize messages
$success_message = '';
$error_message = '';

// Fetch user data from database
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Handle case where user ID exists in session but not in database
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    // Get user activity logs
    $activity_logs = getUserActivityLogs($user_id, 10, $pdo);
    
} catch (PDOException $e) {
    // Log error and show generic message
    error_log("Error fetching user data: " . $e->getMessage());
    $error_message = "An error occurred while loading your profile. Please try again later.";
}

// Process profile update if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Handle profile update
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        
        // Validate input
        if (empty($name)) {
            $error_message = "Name cannot be empty";
        } elseif (empty($email)) {
            $error_message = "Email cannot be empty";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address";
        } else {
            try {
                // Check if email is already used by another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :user_id");
                $stmt->execute(['email' => $email, 'user_id' => $user_id]);
                
                if ($stmt->rowCount() > 0) {
                    $error_message = "Email address is already in use by another account";
                } else {
                    // Update user profile
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET full_name = :full_name, email = :email, bio = :bio, updated_at = NOW() 
                        WHERE id = :user_id
                    ");
                    
                    $stmt->execute([
                        'full_name' => $name,
                        'email' => $email,
                        'bio' => $bio,
                        'user_id' => $user_id
                    ]);
                    
                    // Update session data
                    $_SESSION['user_name'] = $name;
                    
                    // Log the activity
                    logActivity($user_id, 'profile_update', 'Updated profile information', $pdo);
                    
                    // Refresh user data
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
                    $stmt->execute(['user_id' => $user_id]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $success_message = "Profile updated successfully!";
                }
            } catch (PDOException $e) {
                error_log("Error updating profile: " . $e->getMessage());
                $error_message = "An error occurred while updating your profile. Please try again later.";
            }
        }
    } 
    // Handle profile picture upload
    elseif (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_result = uploadProfilePicture($_FILES['profile_picture'], $user_id, $pdo);
        
        if ($upload_result['success']) {
            // Update session with new profile image if needed
            $_SESSION['user_image'] = $upload_result['filename'];
            
            // Log the activity
            logActivity($user_id, 'profile_update', 'Updated profile picture', $pdo);
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
            $stmt->execute(['user_id' => $user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $success_message = "Profile picture updated successfully!";
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload profile picture.';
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
    <title>Your Profile - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Inter%3Awght%40300%3B400%3B500%3B600%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom, #f0f9ff, #e6f7ff);
            color: #334155;
            overflow-x: hidden;
        }
        
        /* Glassmorphism card styles */
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1);
            border-radius: 16px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(31, 38, 135, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }
        
        /* Form input styles */
        .glass-input {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(203, 213, 225, 0.5);
            backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.8);
            border-color: rgba(78, 201, 211, 0.5);
            box-shadow: 0 0 0 3px rgba(78, 201, 211, 0.2);
        }
        
        /* Animations */
        .fade-in-up {
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
        }
        
        @keyframes fadeInUp {
            from { 
                opacity: 0; 
                transform: translateY(30px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        
        /* Decorative elements */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            z-index: -1;
            animation: float 8s ease-in-out infinite alternate;
        }
        
        .blob-1 {
            top: 10%;
            left: 10%;
            width: 300px;
            height: 300px;
            background: rgba(78, 201, 211, 0.15);
        }
        
        .blob-2 {
            bottom: 20%;
            right: 5%;
            width: 350px;
            height: 350px;
            background: rgba(78, 201, 211, 0.1);
            animation-delay: 2s;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(20px, 20px) scale(1.1); }
        }
        
        /* Tab styles */
        .tab-button {
            position: relative;
            transition: all 0.3s ease;
        }
        
        .tab-button.active {
            color: #4EC9D3;
        }
        
        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #4EC9D3;
            border-radius: 2px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Profile avatar */
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4EC9D3, #3ab8c4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 600;
            box-shadow: 0 8px 20px rgba(78, 201, 211, 0.3);
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-b from-sky-50 to-slate-100">
    <!-- Decorative blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    
    <!-- Universal Navbar -->
    <?php include 'components/universal_navbar.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-12 relative z-10">
        <!-- Header section -->
        <div class="relative mb-10 fade-in-up" style="animation-delay: 0.1s;">
            <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-16 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
            <h1 class="text-3xl font-bold text-center mb-3 text-slate-800">Your Profile</h1>
            <p class="text-center text-slate-500 max-w-2xl mx-auto">Manage your account settings and view your activity</p>
        </div>
        
        <?php if ($success_message): ?>
        <div class="bg-green-50/80 backdrop-blur-sm border-l-4 border-green-400 text-green-700 p-4 mb-6 rounded-r-md fade-in-up" role="alert" style="animation-delay: 0.2s;">
            <p class="font-semibold flex items-center">
                <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                Success
            </p>
            <p class="ml-6 text-sm"><?php echo htmlspecialchars($success_message); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="bg-red-50/80 backdrop-blur-sm border-l-4 border-red-400 text-red-700 p-4 mb-6 rounded-r-md fade-in-up" role="alert" style="animation-delay: 0.2s;">
            <p class="font-semibold flex items-center">
                <span class="material-icons text-red-500 mr-2 text-sm">error</span>
                Error
            </p>
            <p class="ml-6 text-sm"><?php echo htmlspecialchars($error_message); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Profile content -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Sidebar with user info -->
            <div class="lg:col-span-1 fade-in-up" style="animation-delay: 0.3s;">
                <div class="glass-card p-6 text-center">
                    <div class="flex justify-center mb-4">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($user['full_name'] ?? 'U', 0, 1)); ?>
                        </div>
                    </div>
                    <h2 class="text-xl font-semibold text-slate-800 mb-1"><?php echo htmlspecialchars($user['full_name'] ?? 'User'); ?></h2>
                    <p class="text-slate-500 text-sm mb-4"><?php echo htmlspecialchars($user['email'] ?? 'email@example.com'); ?></p>
                    
                    <?php if ($is_premium): ?>
                    <div class="bg-amber-50 text-amber-700 px-3 py-1 rounded-full text-xs font-medium inline-flex items-center mb-4">
                        <span class="material-icons text-amber-500 mr-1 text-xs">star</span>
                        Premium Member
                    </div>
                    <?php else: ?>
                    <a href="subscription.php" class="bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-white px-4 py-2 rounded-full text-sm font-medium inline-block mb-4 transition-all duration-300 hover:shadow-lg">
                        Upgrade to Premium
                    </a>
                    <?php endif; ?>
                    
                    <div class="border-t border-slate-200 pt-4 mt-2">
                        <p class="text-sm text-slate-500 mb-1">Member since</p>
                        <p class="font-medium"><?php echo date('F Y', strtotime($user['created_at'] ?? 'now')); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Main content area -->
            <div class="lg:col-span-3 fade-in-up" style="animation-delay: 0.4s;">
                <!-- Tabs navigation -->
                <div class="glass-card p-6 mb-6">
                    <div class="flex border-b border-slate-200 pb-4 mb-6 overflow-x-auto">
                        <button class="tab-button active mr-8 font-medium" data-tab="profile">
                            <span class="flex items-center">
                                <span class="material-icons mr-1 text-base">person</span>
                                Profile
                            </span>
                        </button>
                        <button class="tab-button mr-8 font-medium" data-tab="activity">
                            <span class="flex items-center">
                                <span class="material-icons mr-1 text-base">history</span>
                                Activity Log
                            </span>
                        </button>
                        <?php if ($is_premium): ?>
                        <button class="tab-button font-medium" data-tab="subscription">
                            <span class="flex items-center">
                                <span class="material-icons mr-1 text-base">star</span>
                                Subscription
                            </span>
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Profile tab content -->
                    <div id="profile-tab" class="tab-content active">
                        <h3 class="text-xl font-semibold mb-6 text-slate-800">Edit Profile</h3>
                        
                        <!-- Profile Picture Upload -->
                        <div class="mb-8">
                            <div class="flex flex-col items-center">
                                <div class="relative mb-4 group">
                                    <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-lg">
                                        <img src="<?php echo !empty($user['profile_image']) ? htmlspecialchars($user['profile_image']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=4EC9D3&color=fff&size=128'; ?>" 
                                             alt="Profile Picture" 
                                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                             id="profile-preview">
                                    </div>
                                    <label for="profile-picture" class="absolute bottom-0 right-0 bg-blue-600 text-white p-2 rounded-full cursor-pointer shadow-md hover:bg-blue-700 transition-colors">
                                        <span class="material-icons text-lg">edit</span>
                                        <input type="file" id="profile-picture" name="profile_picture" accept="image/*" class="hidden" onchange="previewImage(this)">
                                    </label>
                                </div>
                                <p class="text-sm text-slate-500 text-center">Click the edit icon to change your profile picture</p>
                            </div>
                            
                            <!-- Hidden form for profile picture submission -->
                            <form id="profile-picture-form" method="post" enctype="multipart/form-data" class="hidden">
                                <input type="file" name="profile_picture" id="profile-picture-input" accept="image/*">
                            </form>
                        </div>
                        
                        <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>" class="space-y-5">
                            <div>
                                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                                    required>
                            </div>
                            
                            <div>
                                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                                    required>
                            </div>
                            
                            <div>
                                <label for="bio" class="block text-sm font-medium text-slate-700 mb-1">Bio</label>
                                <textarea id="bio" name="bio" rows="3" 
                                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                                    placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                <p class="text-xs text-slate-500 mt-1">Tell us a little about yourself</p>
                            </div>
                            
                            <div class="pt-2">
                                <input type="hidden" name="update_profile" value="1">
                                <button type="submit" class="relative overflow-hidden bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] text-white font-medium py-3 px-8 rounded-full transition-all duration-300 hover:shadow-lg hover:shadow-[#4EC9D3]/30 hover:-translate-y-1 group">
                                    <span class="relative z-10 flex items-center">Save Changes
                                        <span class="material-icons ml-2 text-sm transition-transform duration-300 group-hover:translate-x-1">save</span>
                                    </span>
                                    <span class="absolute inset-0 bg-white/20 transform scale-x-0 group-hover:scale-x-100 origin-left transition-transform duration-300"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Account Settings tab content -->
                    <div id="account-tab" class="tab-content">
                        <h3 class="text-xl font-semibold mb-6 text-slate-800">Account Settings</h3>
                        
                        <div class="space-y-6">
                            <div class="glass-card p-5 hover:shadow-md transition-all duration-300">
                                <h4 class="font-medium text-slate-800 mb-2 flex items-center">
                                    <span class="material-icons text-[#4EC9D3] mr-2 text-base">lock</span>
                                    Password
                                </h4>
                                <p class="text-slate-600 text-sm mb-3">Change your password to keep your account secure</p>
                                <a href="change-password.php" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                                    <span>Change Password</span>
                                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                                </a>
                            </div>
                            
                            <div class="glass-card p-5 hover:shadow-md transition-all duration-300">
                                <h4 class="font-medium text-slate-800 mb-2 flex items-center">
                                    <span class="material-icons text-[#4EC9D3] mr-2 text-base">notifications</span>
                                    Notifications
                                </h4>
                                <p class="text-slate-600 text-sm mb-3">Manage your email notification preferences</p>
                                <a href="notification-settings.php" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                                    <span>Notification Settings</span>
                                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                                </a>
                            </div>
                            
                            <div class="glass-card p-5 hover:shadow-md transition-all duration-300">
                                <h4 class="font-medium text-slate-800 mb-2 flex items-center">
                                    <span class="material-icons text-red-500 mr-2 text-base">delete</span>
                                    Delete Account
                                </h4>
                                <p class="text-slate-600 text-sm mb-3">Permanently delete your account and all your data</p>
                                <a href="delete-account.php" class="inline-flex items-center text-red-500 hover:text-red-600 font-medium text-sm transition-all duration-300 hover:translate-x-1">
                                    <span>Delete Account</span>
                                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                    <!-- Activity tab content -->
                    <div id="activity-tab" class="tab-content">
                        <h3 class="text-xl font-semibold mb-6 text-slate-800">Recent Activity</h3>
                        
                        <?php if (!empty($activity_logs)): ?>
                            <div class="space-y-4">
                                <?php foreach ($activity_logs as $log): ?>
                                    <div class="glass-card p-5 hover:shadow-md transition-all duration-300">
                                        <div class="flex items-start">
                                            <div class="bg-blue-100 p-2 rounded-full mr-4">
                                                <span class="material-icons text-blue-600">
                                                    <?php 
                                                    $icons = [
                                                        'profile_update' => 'edit',
                                                        'login' => 'login',
                                                        'password_change' => 'lock',
                                                        'premium_upgrade' => 'star',
                                                        'default' => 'info'
                                                    ];
                                                    echo $icons[$log['activity_type']] ?? $icons['default'];
                                                    ?>
                                                </span>
                                            </div>
                                            <div class="flex-1">
                                                <p class="font-medium text-slate-800">
                                                    <?php 
                                                    $titles = [
                                                        'profile_update' => 'Profile Updated',
                                                        'login' => 'Login Activity',
                                                        'password_change' => 'Password Changed',
                                                        'premium_upgrade' => 'Subscription Updated',
                                                        'default' => 'Activity'
                                                    ];
                                                    echo $titles[$log['activity_type']] ?? $titles['default'];
                                                    ?>
                                                </p>
                                                <p class="text-sm text-slate-600"><?php echo htmlspecialchars($log['description']); ?></p>
                                                <p class="text-xs text-slate-400 mt-1">
                                                    <?php 
                                                    $created = new DateTime($log['created_at']);
                                                    $now = new DateTime();
                                                    $interval = $created->diff($now);
                                                    
                                                    if ($interval->y > 0) {
                                                        echo $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
                                                    } elseif ($interval->m > 0) {
                                                        echo $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
                                                    } elseif ($interval->d > 0) {
                                                        echo $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
                                                    } elseif ($interval->h > 0) {
                                                        echo $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
                                                    } elseif ($interval->i > 0) {
                                                        echo $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
                                                    } else {
                                                        echo 'Just now';
                                                    }
                                                    ?>
                                                    <?php if (!empty($log['ip_address'])): ?>
                                                        <span class="ml-2">•</span>
                                                        <span class="text-xs text-slate-400">
                                                            <?php echo htmlspecialchars($log['ip_address']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </p>
                                                <?php if (!empty($log['user_agent'])): ?>
                                                    <p class="text-xs text-slate-400 mt-1 truncate" title="<?php echo htmlspecialchars($log['user_agent']); ?>">
                                                        <?php echo htmlspecialchars($log['user_agent']); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <span class="material-icons text-slate-300 text-5xl mb-3">history</span>
                                <p class="text-slate-500">No activity to show yet</p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-6 text-center">
                            <button id="load-more-activities" class="text-blue-600 hover:text-blue-700 text-sm font-medium inline-flex items-center">
                                Load more activity
                                <span class="material-icons ml-1 text-base">expand_more</span>
                            </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Subscription tab content (only for premium users) -->
                    <?php if ($is_premium): ?>
                    <div id="subscription-tab" class="tab-content">
                        <h3 class="text-xl font-semibold mb-6 text-slate-800">Your Subscription</h3>
                        
                        <div class="glass-card p-6 border-2 border-amber-200 hover:shadow-amber-100/50 transition-all duration-300">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="font-semibold text-slate-800 flex items-center">
                                    <span class="material-icons text-amber-500 mr-2">workspace_premium</span>
                                    Premium Plan
                                </h4>
                                <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded-full">Active</span>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <p class="text-sm text-slate-500">Next billing date</p>
                                    <p class="font-medium">June 26, 2025</p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-500">Billing amount</p>
                                    <p class="font-medium">₹199 / month</p>
                                </div>
                            </div>
                            
                            <div class="border-t border-slate-200 pt-4 mt-2">
                                <h5 class="font-medium text-slate-800 mb-3">Premium Benefits</h5>
                                <ul class="space-y-2">
                                    <li class="flex items-start">
                                        <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                                        <span class="text-sm text-slate-600">Ad-free experience</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                                        <span class="text-sm text-slate-600">Unlimited lyrics downloads</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                                        <span class="text-sm text-slate-600">Exclusive artist content</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                                        <span class="text-sm text-slate-600">Priority support</span>
                                    </li>
                                </ul>
                            </div>
                            
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="update-payment.php" class="bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-300">
                                    Update Payment Method
                                </a>
                                <a href="cancel-subscription.php" class="text-slate-600 hover:text-slate-800 px-4 py-2 text-sm font-medium transition-colors duration-300">
                                    Cancel Subscription
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            
            // Function to activate a tab
            function activateTab(tabId) {
                // Remove active class from all buttons and contents
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                
                // Add active class to the target button and content
                const activeButton = document.querySelector(`.tab-button[data-tab="${tabId}"]`);
                const activeContent = document.getElementById(`${tabId}-tab`);
                
                if (activeButton) activeButton.classList.add('active');
                if (activeContent) activeContent.classList.add('active');
                
                // Update URL hash
                window.location.hash = tabId;
            }
            
            // Initialize tabs from URL hash or default to 'profile'
            const defaultTab = window.location.hash ? window.location.hash.substring(1) : 'profile';
            activateTab(defaultTab);
            
            // Add click event listeners to tab buttons
            tabButtons.forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const tabId = button.getAttribute('data-tab');
                    activateTab(tabId);
                });
            });
            
            // Handle back/forward navigation
            window.addEventListener('popstate', function() {
                const tabId = window.location.hash ? window.location.hash.substring(1) : 'profile';
                activateTab(tabId);
            });
            
            // Load more activities
            const loadMoreBtn = document.getElementById('load-more-activities');
            if (loadMoreBtn) {
                let isLoading = false;
                let page = 1;
                
                loadMoreBtn.addEventListener('click', async function() {
                    if (isLoading) return;
                    
                    isLoading = true;
                    const originalText = this.innerHTML;
                    this.innerHTML = '<span class="material-icons animate-spin mr-1">refresh</span> Loading...';
                    
                    try {
                        // Simulate API call (replace with actual fetch)
                        await new Promise(resolve => setTimeout(resolve, 1000));
                        
                        // In a real implementation, you would fetch more activities from the server
                        // and append them to the activity list
                        console.log('Loading more activities...', page);
                        
                        // For demo, we'll just show an alert
                        alert('This is a demo. In a real implementation, this would load more activities.');
                        
                        page++;
                        
                    } catch (error) {
                        console.error('Error loading more activities:', error);
                    } finally {
                        this.innerHTML = originalText;
                        isLoading = false;
                    }
                });
            }
            
            // Handle profile picture upload
            const profilePicInput = document.getElementById('profile-picture');
            const profilePicForm = document.getElementById('profile-picture-form');
            
            if (profilePicInput && profilePicForm) {
                profilePicInput.addEventListener('change', function(e) {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        
                        reader.onload = function(event) {
                            const preview = document.getElementById('profile-preview');
                            if (preview) {
                                preview.src = event.target.result;
                            }
                            
                            // Submit the form when a new image is selected
                            const formData = new FormData();
                            formData.append('profile_picture', e.target.files[0]);
                            
                            fetch(window.location.href, {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => {
                                if (!response.ok) throw new Error('Network response was not ok');
                                window.location.reload(); // Reload to show the new image
                            })
                            .catch(error => {
                                console.error('Error uploading profile picture:', error);
                                alert('Failed to upload profile picture. Please try again.');
                            });
                        };
                        
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }
        });
        
        // Function to show toast messages
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            } transition-all duration-300 transform translate-x-full`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            // Trigger reflow
            toast.offsetHeight;
            
            // Slide in
            toast.classList.remove('translate-x-full');
            toast.classList.add('translate-x-0');
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                toast.classList.remove('translate-x-0');
                toast.classList.add('translate-x-full');
                
                // Remove from DOM after animation
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 5000);
        }
        
        // Show any flash messages
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($success_message)): ?>
                showToast('<?php echo addslashes($success_message); ?>', 'success');
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                showToast('<?php echo addslashes($error_message); ?>', 'error');
            <?php endif; ?>
        });
    </script>
</body>
</html>
