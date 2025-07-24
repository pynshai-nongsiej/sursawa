<?php
// Start session with longer timeout for password reset
ini_set('session.gc_maxlifetime', 1800);
session_set_cookie_params(1800);
session_start();

// Include database configuration and header
require_once 'db/config.php';
include 'components/header.php';

// Initialize variables
$error = '';
$success = '';
$show_form = true;
$email = '';
$token = '';

// Check for success message in session
if (isset($_GET['success']) && isset($_SESSION['reset_success'])) {
    $success = $_SESSION['reset_success'];
    unset($_SESSION['reset_success']);
    $show_form = false;
}

// Success and error messages are shown directly on the page

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
    $token = isset($_POST['token']) ? trim($_POST['token']) : '';
    
    if (empty($token) && isset($_SESSION['reset_token'])) {
        $token = $_SESSION['reset_token'];
    }
    
    if (empty($password)) {
        $error = "Password is required";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Look up the token
        try {
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() LIMIT 1");
            $stmt->execute([$token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reset) {
                // Get user by email
                $user_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $user_stmt->execute([$reset['email']]);
                $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    // Update password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $result = $update_stmt->execute([$hashed_password, $user['id']]);
                    
                    if ($update_stmt->rowCount() > 0) {
                        // Invalidate the token
                        try {
                            $pdo->prepare("UPDATE password_resets SET expires_at = NOW() WHERE token = ?")
                               ->execute([$token]);
                            
                            // Clear the token from session
                            unset($_SESSION['reset_token']);
                            
                            // Set success message and redirect to prevent form resubmission
                            $_SESSION['reset_success'] = "Your password has been reset successfully. You can now log in with your new password.";
                            header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                            exit;
                        } catch (PDOException $e) {
                            error_log("Error invalidating token: " . $e->getMessage());
                            $error = "Password was reset, but there was an error cleaning up. Please login with your new password.";
                        }
                    } else {
                        $error = "Failed to update password";
                    }
                } else {
                    $error = "User not found";
                }
            } else {
                $error = "Invalid or expired token";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Process token from URL or session
$token = '';
if (isset($_GET['token'])) {
    $token = trim($_GET['token']);
    $_SESSION['reset_token'] = $token;
} elseif (isset($_SESSION['reset_token'])) {
    $token = $_SESSION['reset_token'];
}

if (!empty($token)) {
    try {
        // Verify token is valid
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reset) {
            $show_form = true;
            $email = $reset['email'];
            error_log("Valid token found for email: " . $email);
        } else {
            $error = "Invalid or expired token. Please request a new password reset link.";
            $show_form = false;
            error_log("Invalid or expired token: " . $token);
        }
    } catch (PDOException $e) {
        $error = "Error processing your request. Please try again later.";
        $show_form = false;
        error_log("Database error in reset_password.php: " . $e->getMessage());
    }
}

// HTML Form
if ($show_form) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Password - Sursawa Khasi</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    </head>
    <body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md mx-auto my-8 border border-gray-100">
            <!-- Logo -->
            <div class="flex justify-center mb-6">
                <a href="/" class="text-2xl font-bold text-sky-600">Sursawa Khasi</a>
            </div>
            <?php if (!empty($success)): ?>
                <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6 rounded-r">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">
                                <?php echo htmlspecialchars($success); ?>
                            </p>
                            <div class="mt-4">
                                <a href="login.php" class="inline-flex items-center text-sm font-medium text-green-600 hover:text-green-500">
                                    Go to Login
                                    <svg class="ml-1 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L12.586 11H5a1 1 0 110-2h7.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center mb-8">
                    <h1 class="text-2xl font-bold text-gray-800">Reset Your Password</h1>
                    <p class="text-gray-600 mt-2 text-sm">Enter your new password below</p>
                </div>
                <?php if (!empty($error)): ?>
                    <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6 rounded-r">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700">
                                    <?php echo htmlspecialchars($error); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="" class="space-y-6">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <input type="password" id="password" name="password" required minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <p class="mt-1 text-sm text-gray-500">Must be at least 8 characters</p>
                    </div>
                    
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                    </div>
                    
                    <div class="pt-2">
                        <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sky-500 transition duration-150 ease-in-out">
                            Reset Password
                        </button>
                    </div>
                    
                    <div class="text-center pt-2">
                        <a href="login.php" class="text-sm font-medium text-sky-600 hover:text-sky-500 hover:underline">
                            ← Back to Login
                        </a>
                    </div>
                </form>
        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
} else {
    // Show error message if token is invalid or expired
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - Sursawa Khasi</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    </head>
    <body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md text-center">
            <div class="mb-6">
                <svg class="mx-auto h-16 w-16 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Error</h2>
            <p class="text-gray-600 mb-6">
                <?php echo !empty($error) ? htmlspecialchars($error) : 'Invalid or expired reset link. Please request a new one.'; ?>
            </p>
            <div class="space-y-4">
                <a href="forgot_password.php" class="inline-flex items-center justify-center w-full px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-sky-600 hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sky-500">
                    Request New Reset Link
                </a>
                <a href="login.php" class="inline-flex items-center justify-center w-full px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900">
                    Back to Login
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
}