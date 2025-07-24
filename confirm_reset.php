<?php
// Set a longer session timeout for password reset
ini_set('session.gc_maxlifetime', 1800); // 30 minutes
session_set_cookie_params(1800);

// Start session
session_start();

// Include database configuration and mail configuration
require_once 'db/config.php';
require_once 'includes/mail_config.php';

// Initialize variables
$error = '';
$success = '';
$token = '';
$show_form = false;

// Check if token is provided
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    // Store token access time
    $_SESSION['token_access_time'] = time();
    
    try {
        // Check if token exists and is valid
        $sql = "SELECT pr.*, u.username, u.email FROM password_resets pr 
                JOIN users u ON pr.user_id = u.id 
                WHERE pr.token = :token AND pr.expires_at > NOW() AND pr.used = 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array('token' => $token));
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reset) {
            $show_form = true;
            $_SESSION['reset_user_id'] = $reset['user_id'];
            $_SESSION['reset_token'] = $token;
        } else {
            $error = "Invalid or expired password reset link. Please request a new one.";
        }
    } catch (PDOException $e) {
        $error = "An error occurred. Please try again later.";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form submission
    if (!isset($_SESSION['token_access_time']) || (time() - $_SESSION['token_access_time'] > 1800)) {
        // Session expired (more than 30 minutes)
        $error = "Session expired. Please start the password reset process again.";
        session_unset();
    } elseif (isset($_SESSION['reset_user_id']) && isset($_SESSION['reset_token'])) {
        $user_id = $_SESSION['reset_user_id'];
        $token = $_SESSION['reset_token'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate passwords
        if (empty($password)) {
            $error = "Please enter a password";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            try {
                // Verify token is still valid
                $sql = "SELECT * FROM password_resets 
                        WHERE token = :token AND user_id = :user_id 
                        AND expires_at > NOW() AND used = 0";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array(
                    'token' => $token,
                    'user_id' => $user_id
                ));
                $reset = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Refresh the session timeout
                $_SESSION['token_access_time'] = time();
                
                if ($reset) {
                    // Update password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET password = :password WHERE id = :user_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array(
                        'password' => $hashed_password,
                        'user_id' => $user_id
                    ));
                    
                    // Mark token as used
                    $sql = "UPDATE password_resets SET used = 1 WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array('id' => $reset['id']));
                    
                    // Send confirmation email
                    $sql = "SELECT username, email FROM users WHERE id = :user_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array('user_id' => $user_id));
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user) {
                        $to = $user['email'];
                        $subject = "Password Changed Successfully - Sursawa Khasi";
                        
                        // Create email message
                        $message = "
                        <html>
                        <head>
                            <title>Password Changed Successfully</title>
                        </head>
                        <body>
                            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px;'>
                                <h2 style='color: #333366;'>Password Changed Successfully</h2>
                                <p>Dear {$user['username']},</p>
                                <p>Your password for your Sursawa Khasi account has been changed successfully.</p>
                                <p>If you did not make this change, please contact us immediately.</p>
                                <p>Thank you,<br>Sursawa Khasi Team</p>
                            </div>
                        </body>
                        </html>
                        ";
                        
                        // Send email using Hostinger SMTP
                        send_email($to, $subject, $message);
                    }
                    
                    // Clear session variables
                    unset($_SESSION['reset_user_id']);
                    unset($_SESSION['reset_token']);
                    
                    $success = "Your password has been changed successfully. You can now login with your new password.";
                    $show_form = false;
                } else {
                    $error = "Invalid or expired password reset link. Please request a new one.";
                    $show_form = false;
                }
            } catch (PDOException $e) {
                $error = "An error occurred. Please try again later.";
            }
        }
    } else {
        $error = "Invalid session. Please try again.";
    }
} else {
    $error = "Invalid request. Please use the reset link sent to your email.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Script to hide debug buttons -->
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Reset Password - Sursawa Khasi</title>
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
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100 selection:bg-sky-500/10 selection:text-sky-600" style='font-family: "Inter", sans-serif;'>
    <!-- Page transition element -->
    <div class="page-transition"></div>
    
    <!-- Universal Navbar -->
    <?php include 'components/universal_navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="bg-[#4EC9D3] py-16 flex flex-col items-center justify-center">
        <?php include 'components/decorative-elements.php'; ?>
        
        <div class="w-full max-w-md p-8 sm:p-12 glassmorphism mx-auto">
            <h1 class="text-2xl font-bold mb-6 text-center">Reset Password</h1>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                    <p><?php echo $error; ?></p>
                </div>
                <div class="text-center mt-4">
                    <a href="reset_password.php" class="inline-block bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Request New Reset Link
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                    <p><?php echo $success; ?></p>
                </div>
                <div class="text-center mt-4">
                    <a href="login.php" class="inline-block bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Go to Login
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($show_form): ?>
                <p class="mb-4">Please enter your new password below.</p>
                
                <form method="post" action="">
                    <div class="mb-4">
                        <label for="password" class="block text-gray-700 text-sm font-bold mb-2">New Password</label>
                        <input type="password" id="password" name="password" required 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <p class="text-gray-600 text-xs mt-1">Password must be at least 8 characters long</p>
                    </div>
                    
                    <div class="mb-6">
                        <label for="confirm_password" class="block text-gray-700 text-sm font-bold mb-2">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div class="flex items-center justify-center">
                        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                            Reset Password
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    </div>

    <!-- Include footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
    // Page transition effect
    document.addEventListener('DOMContentLoaded', function() {
        const transition = document.querySelector('.page-transition');
        transition.classList.add('active');
        
        setTimeout(() => {
            transition.classList.remove('active');
        }, 500);
    });
    </script>
</body>
</html>
