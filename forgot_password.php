<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Include header
include 'components/header.php';

// Initialize variables
$message = '';
$error = '';

// Message is set directly in the form processing code above

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate email
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate unique token
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Debug user email
                error_log("Processing password reset for email: " . $email);
                
                // Check if password_resets table exists
                try {
                    $table_check = $pdo->query("SHOW TABLES LIKE 'password_resets'")->rowCount();
                    error_log("password_resets table exists: " . ($table_check > 0 ? 'Yes' : 'No'));
                    
                    // First, invalidate any existing tokens for this email
                    $invalidate = $pdo->prepare("UPDATE password_resets SET expires_at = NOW() WHERE email = ?");
                    $invalidate->execute([$email]);
                } catch (PDOException $e) {
                    error_log("Error checking/updating password_resets table: " . $e->getMessage());
                    
                    // Create the table if it doesn't exist
                    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        email VARCHAR(100) NOT NULL,
                        token VARCHAR(100) NOT NULL,
                        verification_code VARCHAR(10) DEFAULT NULL,
                        expires_at DATETIME NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )");
                    error_log("Created password_resets table");
                }
                
                // Insert token into database
                $insert = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $insert->execute([$email, $token, $expires_at]);
                
                // Create reset link - use absolute URL to ensure it works in emails
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
                $reset_link = "$protocol://$_SERVER[HTTP_HOST]" . str_replace('forgot_password.php', 'reset_password.php', $_SERVER['PHP_SELF']) . "?token=$token";
                error_log("Reset link generated: " . $reset_link); // Debug log
                
                // Send email with reset link
                $to = $email;
                $subject = 'Password Reset Request';
                $message = "
                <html>
                <head>
                    <title>Password Reset Request</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .button {
                            display: inline-block; 
                            padding: 10px 20px; 
                            background-color: #4CAF50; 
                            color: white; 
                            text-decoration: none; 
                            border-radius: 5px;
                            margin: 15px 0;
                        }
                        .footer { 
                            margin-top: 30px; 
                            font-size: 12px; 
                            color: #777; 
                            border-top: 1px solid #eee; 
                            padding-top: 10px;
                        }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <h2>Password Reset Request</h2>
                        <p>Hello,</p>
                        <p>We received a request to reset your password. Click the button below to set a new password:</p>
                        <p><a href='$reset_link' class='button'>Reset Password</a></p>
                        <p>Or copy and paste this link into your browser:</p>
                        <p><code>$reset_link</code></p>
                        <p>This link will expire in 1 hour.</p>
                        <p>If you didn't request this password reset, you can safely ignore this email.</p>
                        <div class='footer'>
                            <p>Best regards,<br>Sursawa Khasi Team</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                // Always set content-type when sending HTML email
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= 'From: Sursawa Khasi <noreply@sursawakhasi.com>' . "\r\n";
                
                // Send the email
                $mail_sent = @mail($to, $subject, $message, $headers);
                error_log("Password reset email sent to $email. Mail function returned: " . ($mail_sent ? 'true' : 'false'));
                
                // Always show success message even if mail fails (security best practice)
                $message = "If an account with that email exists, we've sent a password reset link to your email address.";
                
                // Log the error if mail failed
                if (!$mail_sent) {
                    error_log("Failed to send password reset email to $email");
                }
                
                // Log the reset link to a file as a fallback
                $log_message = "[" . date('Y-m-d H:i:s') . "] Password reset requested for $email\n";
                file_put_contents('password_reset_links.log', $log_message, FILE_APPEND);
            } else {
                // Don't reveal if email exists or not for security
                $message = "If your email address exists in our database, you will receive a password reset link at your email address shortly.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("Password reset database error: " . $e->getMessage());
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
            error_log("Password reset error: " . $e->getMessage());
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
    <title>Forgot Password - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-hover: #2563eb;
            --text-color: #1f2937;
            --text-muted: #6b7280;
            --bg-color: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Noto Sans', sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        .glassmorphism {
            background: var(--card-bg);
            border-radius: 1rem;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 2rem;
            width: 100%;
            margin: 1rem 0;
        }
        
        @media (min-width: 768px) {
            .glassmorphism {
                padding: 2.5rem;
                margin: 2rem 0;
            }
        }
        
        .form-container {
            width: 100%;
            max-width: 28rem;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        @media (min-width: 640px) {
            .form-container {
                padding: 0;
            }
        }
        
        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
            width: 100%;
        }
        
        .input-group input {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 3rem;
            font-size: 1rem;
            line-height: 1.5;
            color: var(--text-color);
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        
        .input-group input:focus {
            outline: 0;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }
        
        .input-group input::placeholder {
            color: var(--text-muted);
            opacity: 1;
        }
        
        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 0.875rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.5;
            color: white;
            text-align: center;
            text-decoration: none;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
            border: 1px solid transparent;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.05);
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-hover) 0%, #1d4ed8 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        
        .btn-primary:focus {
            outline: 0;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            position: relative;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            border: 1px solid transparent;
            border-radius: 0.5rem;
            display: flex;
            align-items: flex-start;
            width: 100%;
            box-sizing: border-box;
        }
        
        .alert-success {
            background-color: #f0fdf4;
            border-color: #a7f3d0;
            color: #065f46;
        }
        
        .alert-error {
            background-color: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        
        .alert-icon {
            margin-right: 0.75rem;
            margin-top: 0.125rem;
            flex-shrink: 0;
            width: 1.25rem;
            height: 1.25rem;
        }
        
        .alert-content {
            flex: 1;
            min-width: 0;
        }
        
        .alert-content p {
            margin: 0;
            font-size: 0.9375rem;
            line-height: 1.5;
        }
        
        /* Animation for floating labels */
        .floating-label {
            position: absolute;
            top: 0.75rem;
            left: 3rem;
            font-size: 1rem;
            color: #94a3b8;
            transition: all 0.2s ease-out;
            pointer-events: none;
        }
        
        .input-group input:focus + .floating-label,
        .input-group input:not(:placeholder-shown) + .floating-label {
            top: -0.75rem;
            left: 0.75rem;
            font-size: 0.75rem;
            color: #3b82f6;
            background-color: #fff;
            padding: 0 0.25rem;
        }
        
        /* Footer Styles */
        footer {
            margin-top: auto;
            padding: 1.5rem 1rem;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.875rem;
            border-top: 1px solid var(--border-color);
            background-color: var(--card-bg);
        }
        
        footer p {
            margin: 0.5rem 0;
        }
        
        footer a {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        
        footer a:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }
        
        /* Responsive adjustments */
        @media (max-width: 640px) {
            .form-container {
                padding: 0 1rem;
                margin: 1rem 0;
            }
            
            .glassmorphism {
                border-radius: 0;
                border-left: none;
                border-right: none;
                padding: 1.5rem 1rem;
                margin: 0;
                box-shadow: none;
            }
            
            .input-group input {
                padding: 0.75rem 1rem 0.75rem 2.75rem;
                font-size: 1rem;
            }
            
            .input-icon {
                left: 0.75rem;
            }
            
            .btn-primary {
                padding: 0.75rem 1.25rem;
            }
            
            .alert {
                padding: 0.75rem 1rem;
                margin-bottom: 1.25rem;
            }
        }
        
        @media (max-width: 480px) {
            .form-container {
                padding: 0 0.75rem;
            }
            
            .glassmorphism {
                padding: 1.25rem 0.75rem;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .input-group input {
                font-size: 0.9375rem;
            }
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4EC9D3 0%, #3ab8c4 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-50 min-h-screen flex flex-col">
    <main class="flex-grow flex items-center justify-center p-4">
        <div class="form-container">
            <div class="glassmorphism">
                <!-- Logo and Title -->
                <div class="text-center mb-8">
                    <a href="/" class="inline-block text-3xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                        Sursawa Khasi
                    </a>
                    <h1 class="text-2xl font-semibold text-gray-800 mt-3">Reset Your Password</h1>
                    <p class="text-gray-600 mt-2">Enter your email to receive a password reset link</p>
                </div>
        
        <!-- Include decorative elements if needed -->
        <?php if (file_exists('components/decorative-elements.php')): ?>
            <?php include 'components/decorative-elements.php'; ?>
        <?php endif; ?>
        
        <!-- Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success">
                <svg class="alert-icon h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="text-sm font-medium text-green-800">
                        <?php echo htmlspecialchars($message); ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <svg class="alert-icon h-5 w-5 text-red-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="text-sm font-medium text-red-800">
                        <?php echo htmlspecialchars($error); ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Password Reset Form -->
        <form method="post" class="space-y-6">
            <div class="input-group">
                <span class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                    </svg>
                </span>
                <input type="email" id="email" name="email" class="form-input" placeholder=" " required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                <label for="email" class="floating-label">Email Address</label>
            </div>
            
            <div>
                <button type="submit" class="btn-primary">
                    <span>Send Reset Link</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-2" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L12.586 11H5a1 1 0 110-2h7.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
        </form>
        
        <!-- Back to Login -->
        <div class="mt-6 text-center text-sm">
            <p class="text-gray-600">
                Remember your password? 
                <a href="login.php" class="font-medium text-blue-600 hover:text-blue-500 hover:underline transition-colors">
                    Sign in
                </a>
            </p>
        </div>
    </div>
</main>
    
<!-- Footer -->
<footer>
    <div class="container mx-auto px-4">
        <p>&copy; <?php echo date('Y'); ?> Sursawa Khasi. All rights reserved.</p>
        <p class="text-sm mt-1">
            <a href="privacy.php" class="hover:underline">Privacy Policy</a> 
            <span class="mx-2">•</span>
            <a href="terms.php" class="hover:underline">Terms of Service</a>
        </p>
    </div>
</footer>
    
<script>
    // Add animation to input fields
    document.addEventListener('DOMContentLoaded', function() {
        const inputs = document.querySelectorAll('input');
        
        inputs.forEach(input => {
            // Check if input already has a value (e.g., from form submission)
            if (input.value !== '') {
                const label = input.parentNode.querySelector('label');
                if (label) label.classList.add('active');
            }
            
            // Add focus event
            input.addEventListener('focus', function() {
                const label = this.parentNode.querySelector('label');
                if (label) label.classList.add('active');
            });
            
            // Add blur event
            input.addEventListener('blur', function() {
                if (this.value === '') {
                    const label = this.parentNode.querySelector('label');
                    if (label) label.classList.remove('active');
                }
            });
            
            // Trigger blur on page load for prefilled inputs
            if (input.value) {
                input.dispatchEvent(new Event('blur'));
            }
        });
        
        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    });
</script>
</body>
</html>
