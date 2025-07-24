<?php
// Fix for URL redirection issues

error_reporting(E_ALL);
ini_set('display_errors', 1);

function redirect($url) {
    // Remove any existing base path
    $url = ltrim($url, '/');
    
    // Check if running on localhost with a port
    if (strpos($_SERVER['HTTP_HOST'], 'localhost:') !== false) {
        // Extract port number
        $parts = explode(':', $_SERVER['HTTP_HOST']);
        $port = isset($parts[1]) ? $parts[1] : '80';
        
        // Construct full URL with port
        $baseUrl = 'http://localhost:' . $port;
        $redirectUrl = $baseUrl . '/' . ltrim($url, '/');
    } else {
        // For production, use the current scheme and host
        $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $baseUrl = "$scheme://$host";
        $redirectUrl = $baseUrl . '/' . ltrim($url, '/');
    }
    
    // Ensure we don't have duplicate slashes
    $redirectUrl = str_replace('//', '/', $redirectUrl);
    $redirectUrl = str_replace(':/', '://', $redirectUrl);
    
    // Perform the redirect
    header("Location: $redirectUrl");
    exit;
}

// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session
session_start();

// Check if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    redirect('/admin/dashboard.php');
}

// Check if login form was submitted
$error = '';
// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    try {
        // Find user with case-insensitive username
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = LOWER(:username) AND role = 'admin'");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login time
            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
            $updateStmt->execute(['id' => $user['id']]);
            
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password';
        }
    } catch (PDOException $e) {
        $error = 'Database error. Please try again.';
        error_log("Login error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Sursawa Khasi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #4EC9D3 0%, #3ab8c4 100%);
            background-attachment: fixed;
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            position: relative;
        }
        
        .glassmorphism::before {
            content: '';
            position: absolute;
            top: 0;
            left: -50%;
            width: 200%;
            height: 4px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: shimmer 4s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .input-field {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 30px;
            color: #333;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .input-field:focus {
            background: #ffffff;
            border-color: #4EC9D3;
            box-shadow: 0 0 0 3px rgba(78, 201, 211, 0.3);
            outline: none;
            transform: scale(1.01);
        }
        
        .input-field::placeholder {
            color: rgba(102, 102, 102, 0.6);
            transition: all 0.3s ease;
        }
        
        .input-field:focus::placeholder {
            opacity: 0;
            transform: translateX(10px);
        }
        
        /* Typing cursor animation */
        .input-field:focus::after {
            content: '|';
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #4EC9D3;
            animation: blink 1s infinite;
            font-weight: 300;
            font-size: 20px;
            line-height: 0;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0; }
        }
        
        /* Animated input fields */
        .animated-input {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .animated-input label {
            position: absolute;
            left: 50px;
            top: 12px;
            color: #666;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 14px;
            z-index: 5;
        }
        
        .animated-input input:focus + label,
        .animated-input input:not(:placeholder-shown) + label {
            top: -12px;
            left: 20px;
            font-size: 12px;
            background: #4EC9D3;
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-weight: 500;
            box-shadow: 0 4px 10px rgba(78, 201, 211, 0.2);
            transform: translateY(0) scale(1.05);
            letter-spacing: 0.5px;
        }
        
        /* Typing animation */
        .animated-input input:focus {
            background-image: linear-gradient(to right, rgba(78, 201, 211, 0.05) 0%, rgba(255, 255, 255, 0) 5%);
            background-size: 200% 100%;
            animation: typing-gradient 2s infinite;
        }
        
        @keyframes typing-gradient {
            0% { background-position: 100% 0; }
            100% { background-position: 0 0; }
        }
        
        /* Ripple effect on click */
        .input-field {
            position: relative;
            overflow: hidden;
        }
        
        .input-field .ripple {
            position: absolute;
            background: rgba(78, 201, 211, 0.2);
            border-radius: 50%;
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        .btn-primary {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.3));
            z-index: -1;
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s ease;
        }
        
        .btn-primary:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary:hover::before {
            transform: scaleX(1);
        }
        
        .btn-secondary {
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        /* Decorative elements */
        .decoration {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 70%, transparent 100%);
            z-index: -1;
        }
        
        .decoration-top-right {
            top: -150px;
            right: -150px;
            width: 400px;
            height: 400px;
            animation: float 15s ease-in-out infinite alternate;
        }
        
        .decoration-bottom-left {
            bottom: -150px;
            left: -150px;
            width: 350px;
            height: 350px;
            animation: float 20s ease-in-out infinite alternate-reverse;
        }
        
        .decoration-center {
            top: 50%;
            left: 50%;
            width: 500px;
            height: 500px;
            transform: translate(-50%, -50%);
            opacity: 0.05;
            animation: pulse 10s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(30px, 30px) rotate(10deg); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.05; }
            50% { transform: translate(-50%, -50%) scale(1.1); opacity: 0.08; }
        }
    </style>
</head>
<body class="selection:bg-white/30 selection:text-[#4EC9D3]">
    <!-- Decorative elements -->
    <div class="decoration decoration-top-right"></div>
    <div class="decoration decoration-bottom-left"></div>
    <div class="decoration decoration-center"></div>
    
    <div class="container px-4 py-8 mx-auto max-w-md">
        <div class="glassmorphism p-8 w-full">
            <!-- Logo with animation -->
            <div class="mb-8 flex justify-center">
                <div class="scale-[0.4] origin-center hover:scale-[0.45] transition-transform duration-300">
                    <?php $logo_variant = 'teal'; include '../components/logo.php'; ?>
                </div>
            </div>
            
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold mb-2" style="font-family: 'Montserrat', sans-serif; font-weight: 700;">
                    Admin Login
                </h2>
                <p class="text-white/70">Sursawa Administration</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-500/20 border border-red-500/30 text-white rounded-lg p-4 mb-6 flex items-center">
                    <span class="material-icons mr-2">error_outline</span>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <form method="post" action="" class="space-y-6">
                <div class="animated-input relative">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                            <span class="material-icons text-xl">person</span>
                        </span>
                        <input type="text" id="username" name="username" required
                            class="input-field w-full py-3 pl-10 pr-4 focus:outline-none"
                            placeholder=" ">
                        <label for="username">Username</label>
                    </div>
                </div>
                
                <div class="animated-input relative">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                            <span class="material-icons text-xl">lock</span>
                        </span>
                        <input type="password" id="password" name="password" required
                            class="input-field w-full py-3 pl-10 pr-4 focus:outline-none"
                            placeholder=" ">
                        <label for="password">Password</label>
                    </div>
                </div>
                
                <div class="pt-4 space-y-4">
                    <button type="submit" class="btn-primary w-full py-3 px-4 flex items-center justify-center text-white font-medium">
                        <span class="material-icons mr-2">login</span>
                        <span>Login</span>
                    </button>
                    
                    <a href="../index.php" class="btn-secondary w-full py-3 px-4 flex items-center justify-center text-white font-medium">
                        <span class="material-icons mr-2">home</span>
                        <span>Back to Website</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Add ripple effect to input fields
        document.addEventListener('DOMContentLoaded', function() {
            const inputFields = document.querySelectorAll('.input-field');
            
            inputFields.forEach(input => {
                input.addEventListener('click', function(e) {
                    // Create ripple element
                    const ripple = document.createElement('span');
                    ripple.classList.add('ripple');
                    this.appendChild(ripple);
                    
                    // Position the ripple where clicked
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = e.clientX - rect.left - (size / 2) + 'px';
                    ripple.style.top = e.clientY - rect.top - (size / 2) + 'px';
                    
                    // Remove ripple after animation completes
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
            
            // Add subtle animation to buttons
            const buttons = document.querySelectorAll('button, .btn-primary, .btn-secondary');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
    
    <!-- Copyright -->
    <div class="mt-8 text-center text-white/40 text-xs fixed bottom-4 w-full">
        &copy; <?php echo date('Y'); ?> Sursawa. Baroh ki jingai hukum la klew.
    </div>
</body>
</html>
