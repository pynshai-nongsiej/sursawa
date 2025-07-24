<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect to chat page or requested page
    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'chat';
    header("Location: {$redirect}.php");
    exit;
}

include 'components/header.php';


// Process registration form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate form data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $error = 'Email already exists. Please use a different email or login.';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
                $result = $stmt->execute([$name, $name, $email, $hashed_password]);
                
                if ($result) {
                    // Get the new user ID
                    $user_id = $pdo->lastInsertId();
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_premium'] = false;
                    $_SESSION['login_time'] = time();
                    $_SESSION['username'] = $name;
                    
                    // Redirect to requested page or chat page
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'chat';
                    header("Location: {$redirect}.php");
                    exit;
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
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
    <title>Register - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body {
            font-family: 'Noto Sans', sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        
        .animated-input {
            position: relative;
        }
        
        .animated-input input {
            border: none;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            padding: 10px 0;
            padding-left: 35px;
            font-size: 16px;
            color: #333;
            width: 100%;
            transition: border-color 0.3s;
        }
        
        .animated-input input:focus {
            outline: none;
            border-bottom-color: #4EC9D3;
        }
        
        .animated-input label {
            position: absolute;
            top: 10px;
            left: 35px;
            font-size: 16px;
            color: #666;
            transition: all 0.3s ease;
            pointer-events: none;
        }
        
        .animated-input input:focus + label,
        .animated-input input:not(:placeholder-shown) + label {
            top: -10px;
            left: 0;
            font-size: 12px;
            color: #4EC9D3;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4EC9D3 0%, #3ab8c4 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }
        
        /* Password strength indicator */
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .strength-weak {
            background-color: #ff4d4d;
            width: 30%;
        }
        
        .strength-medium {
            background-color: #ffa64d;
            width: 60%;
        }
        
        .strength-strong {
            background-color: #4dff4d;
            width: 100%;
        }
    </style>
</head>
<body class="bg-[#f8f9fa]">
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-12">
        <div class="max-w-md mx-auto">
            <div class="bg-white rounded-xl p-8 shadow-lg animate-fade-in">
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Create an Account</h1>
                    <p class="text-gray-600">Join the Sursawa Khasi community</p>
                </div>
                
                <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Error</p>
                    <p><?php echo $error; ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Success</p>
                    <p><?php echo $success; ?></p>
                </div>
                <?php endif; ?>
                
                <form method="post" action="<?php echo $_SERVER['PHP_SELF'] . (isset($_GET['redirect']) ? '?redirect=' . $_GET['redirect'] : ''); ?>" class="space-y-6">
                    <div class="animated-input relative">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                                <i class="material-icons">person</i>
                            </span>
                            <input type="text" id="name" name="name" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" placeholder=" " required>
                            <label for="name" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-[#4EC9D3] peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-9">Full Name</label>
                        </div>
                    </div>
                    
                    <div class="animated-input relative">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                                <i class="material-icons">email</i>
                            </span>
                            <input type="email" id="email" name="email" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" placeholder=" " required>
                            <label for="email" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-[#4EC9D3] peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-9">Email Address</label>
                        </div>
                    </div>
                    
                    <div class="animated-input relative">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                                <i class="material-icons">lock</i>
                            </span>
                            <input type="password" id="password" name="password" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" placeholder=" " required>
                            <label for="password" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-[#4EC9D3] peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-9">Password</label>
                        </div>
                        <div id="password-strength" class="password-strength"></div>
                        <p id="password-feedback" class="text-xs mt-1 text-gray-500"></p>
                    </div>
                    
                    <div class="animated-input relative">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 z-10">
                                <i class="material-icons">lock_outline</i>
                            </span>
                            <input type="password" id="confirm_password" name="confirm_password" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#4EC9D3] focus:border-transparent" placeholder=" " required>
                            <label for="confirm_password" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-[#4EC9D3] peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-9">Confirm Password</label>
                        </div>
                        <p id="password-match" class="text-xs mt-1 text-gray-500"></p>
                    </div>
                    
                    <div class="flex items-center">
                        <input id="terms" name="terms" type="checkbox" class="h-4 w-4 text-[#4EC9D3] focus:ring-[#4EC9D3] border-gray-300 rounded" required>
                        <label for="terms" class="ml-2 block text-sm text-gray-700">
                            I agree to the <a href="#" class="text-[#4EC9D3] hover:text-[#3ab8c4]">Terms of Service</a> and <a href="#" class="text-[#4EC9D3] hover:text-[#3ab8c4]">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <div class="pt-4 space-y-4">
                        <button type="submit" class="btn-primary w-full py-3 px-4 flex items-center justify-center text-white font-medium rounded-lg">
                            <span class="material-icons mr-2">person_add</span>
                            <span>Create Account</span>
                        </button>
                        
                        <div class="text-center">
                            <p class="text-sm text-gray-600">
                                Already have an account? 
                                <a href="login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . $_GET['redirect'] : ''; ?>" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium">
                                    Log in
                                </a>
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Include footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Add animation to input fields
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="password"]');
            
            inputs.forEach(input => {
                // Check if input has value on page load
                if (input.value.trim() !== '') {
                    input.classList.add('has-value');
                }
                
                // Add event listeners
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                    if (this.value.trim() !== '') {
                        this.classList.add('has-value');
                    } else {
                        this.classList.remove('has-value');
                    }
                });
            });
            
            // Password strength checker
            const passwordInput = document.getElementById('password');
            const passwordStrength = document.getElementById('password-strength');
            const passwordFeedback = document.getElementById('password-feedback');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let feedback = '';
                
                if (password.length >= 6) {
                    strength += 1;
                }
                
                if (password.match(/[A-Z]/)) {
                    strength += 1;
                }
                
                if (password.match(/[0-9]/)) {
                    strength += 1;
                }
                
                if (password.match(/[^A-Za-z0-9]/)) {
                    strength += 1;
                }
                
                // Update UI based on strength
                passwordStrength.className = 'password-strength';
                
                if (password.length === 0) {
                    passwordStrength.style.width = '0';
                    passwordFeedback.textContent = '';
                } else if (strength < 2) {
                    passwordStrength.classList.add('strength-weak');
                    passwordFeedback.textContent = 'Weak password';
                    passwordFeedback.className = 'text-xs mt-1 text-red-500';
                } else if (strength < 4) {
                    passwordStrength.classList.add('strength-medium');
                    passwordFeedback.textContent = 'Medium strength password';
                    passwordFeedback.className = 'text-xs mt-1 text-orange-500';
                } else {
                    passwordStrength.classList.add('strength-strong');
                    passwordFeedback.textContent = 'Strong password';
                    passwordFeedback.className = 'text-xs mt-1 text-green-500';
                }
            });
            
            // Password match checker
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordMatch = document.getElementById('password-match');
            
            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (confirmPassword.length === 0) {
                    passwordMatch.textContent = '';
                } else if (password === confirmPassword) {
                    passwordMatch.textContent = 'Passwords match';
                    passwordMatch.className = 'text-xs mt-1 text-green-500';
                } else {
                    passwordMatch.textContent = 'Passwords do not match';
                    passwordMatch.className = 'text-xs mt-1 text-red-500';
                }
            }
            
            confirmPasswordInput.addEventListener('input', checkPasswordMatch);
            passwordInput.addEventListener('input', checkPasswordMatch);
        });
    </script>
</body>
</html>
