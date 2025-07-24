<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=subscription');
    exit;
}

// Check if payment was successful
if (!isset($_SESSION['payment_success']) || !$_SESSION['payment_success']) {
    header('Location: subscription.php');
    exit;
}

// Get payment details from session
$transaction_id = isset($_SESSION['transaction_id']) ? $_SESSION['transaction_id'] : '';
$plan_name = isset($_SESSION['plan_name']) ? $_SESSION['plan_name'] : '';
$subscription_end = isset($_SESSION['subscription_end']) ? $_SESSION['subscription_end'] : '';

// Clear payment session variables
unset($_SESSION['payment_success']);
unset($_SESSION['transaction_id']);
unset($_SESSION['plan_name']);
unset($_SESSION['subscription_end']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Payment Successful - Sursawa Khasi</title>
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
        
        .success-checkmark {
            width: 80px;
            height: 80px;
            margin: 0 auto;
            position: relative;
        }
        
        .success-checkmark .check-icon {
            width: 80px;
            height: 80px;
            position: relative;
            border-radius: 50%;
            box-sizing: content-box;
            border: 4px solid #4EC9D3;
        }
        
        .success-checkmark .check-icon::before {
            top: 3px;
            left: -2px;
            width: 30px;
            transform-origin: 100% 50%;
            border-radius: 100px 0 0 100px;
        }
        
        .success-checkmark .check-icon::after {
            top: 0;
            left: 30px;
            width: 60px;
            transform-origin: 0 50%;
            border-radius: 0 100px 100px 0;
            animation: rotate-circle 4.25s ease-in;
        }
        
        .success-checkmark .check-icon::before, .success-checkmark .check-icon::after {
            content: '';
            height: 100px;
            position: absolute;
            background: #f8f9fa;
            transform: rotate(-45deg);
        }
        
        .success-checkmark .check-icon .icon-line {
            height: 5px;
            background-color: #4EC9D3;
            display: block;
            border-radius: 2px;
            position: absolute;
            z-index: 10;
        }
        
        .success-checkmark .check-icon .icon-line.line-tip {
            top: 46px;
            left: 14px;
            width: 25px;
            transform: rotate(45deg);
            animation: icon-line-tip 0.75s;
        }
        
        .success-checkmark .check-icon .icon-line.line-long {
            top: 38px;
            right: 8px;
            width: 47px;
            transform: rotate(-45deg);
            animation: icon-line-long 0.75s;
        }
        
        .success-checkmark .check-icon .icon-circle {
            top: -4px;
            left: -4px;
            z-index: 10;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            position: absolute;
            box-sizing: content-box;
            border: 4px solid rgba(78, 201, 211, 0.5);
        }
        
        .success-checkmark .check-icon .icon-fix {
            top: 8px;
            width: 5px;
            left: 26px;
            z-index: 1;
            height: 85px;
            position: absolute;
            transform: rotate(-45deg);
            background-color: #f8f9fa;
        }
        
        @keyframes rotate-circle {
            0% {
                transform: rotate(-45deg);
            }
            5% {
                transform: rotate(-45deg);
            }
            12% {
                transform: rotate(-405deg);
            }
            100% {
                transform: rotate(-405deg);
            }
        }
        
        @keyframes icon-line-tip {
            0% {
                width: 0;
                left: 1px;
                top: 19px;
            }
            54% {
                width: 0;
                left: 1px;
                top: 19px;
            }
            70% {
                width: 50px;
                left: -8px;
                top: 37px;
            }
            84% {
                width: 17px;
                left: 21px;
                top: 48px;
            }
            100% {
                width: 25px;
                left: 14px;
                top: 45px;
            }
        }
        
        @keyframes icon-line-long {
            0% {
                width: 0;
                right: 46px;
                top: 54px;
            }
            65% {
                width: 0;
                right: 46px;
                top: 54px;
            }
            84% {
                width: 55px;
                right: 0px;
                top: 35px;
            }
            100% {
                width: 47px;
                right: 8px;
                top: 38px;
            }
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
<body class="bg-[#f8f9fa]">
    <!-- Navbar -->
    <header class="sticky top-0 z-50 flex items-center justify-between whitespace-nowrap border-b border-slate-200/70 bg-white/60 px-6 sm:px-10 py-4 backdrop-blur-lg shadow-sm">
        <div class="flex items-center gap-6 sm:gap-8">
            <div class="flex items-center">
                <?php $logo_variant = 'navbar'; include 'components/logo.php'; ?>
            </div>
            <nav class="hidden sm:flex items-center gap-4">
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="index.php">Home</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="lyrics.php">Lyrics</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="news.php">News</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="chat.php">Chats</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="artists.php">Artists</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="about.php">About</a>
                <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="contact.php">Contact</a>
            </nav>
        </div>
        <div class="flex items-center gap-3 sm:gap-4">
            <span class="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white text-xs font-bold py-1 px-2 rounded-full">PREMIUM</span>
            <a href="profile.php" class="text-slate-700 hover:text-sky-600 text-sm font-medium">
                <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </a>
            <a href="logout.php" class="text-slate-500 hover:text-slate-700">
                <span class="material-icons text-sm">logout</span>
            </a>
        </div>
    </header>
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-12">
        <div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg overflow-hidden animate-fade-in">
            <div class="bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] text-white p-8 text-center">
                <div class="success-checkmark">
                    <div class="check-icon">
                        <span class="icon-line line-tip"></span>
                        <span class="icon-line line-long"></span>
                        <div class="icon-circle"></div>
                        <div class="icon-fix"></div>
                    </div>
                </div>
                <h1 class="text-3xl font-bold mb-2">Payment Successful!</h1>
                <p class="text-xl">Thank you for becoming a premium member</p>
            </div>
            <div class="p-8">
                <div class="mb-6">
                    <h2 class="text-xl font-bold mb-4 text-gray-800">Subscription Details</h2>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Plan</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($plan_name); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Transaction ID</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($transaction_id); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Status</p>
                                <p class="font-semibold text-green-600">Completed</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Valid Until</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($subscription_end); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mb-8">
                    <h2 class="text-xl font-bold mb-4 text-gray-800">What's Next?</h2>
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <span class="material-icons text-[#4EC9D3] mr-2 mt-0.5">check_circle</span>
                            <span>You now have access to all premium artist chat rooms</span>
                        </li>
                        <li class="flex items-start">
                            <span class="material-icons text-[#4EC9D3] mr-2 mt-0.5">check_circle</span>
                            <span>Enjoy an ad-free experience across the entire platform</span>
                        </li>
                        <li class="flex items-start">
                            <span class="material-icons text-[#4EC9D3] mr-2 mt-0.5">check_circle</span>
                            <span>Get early access to new releases and exclusive content</span>
                        </li>
                    </ul>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="artist-chats.php" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300 text-center">
                        Explore Artist Chats
                    </a>
                    <a href="index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold py-2 px-6 rounded-lg transition duration-300 text-center">
                        Return to Homepage
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Email confirmation notice -->
        <div class="max-w-2xl mx-auto mt-6 bg-blue-50 rounded-lg p-4 border border-blue-200 text-center text-blue-700">
            <p>A confirmation email has been sent to your registered email address with all the details of your subscription.</p>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="bg-[#333] text-white py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between">
                <div class="mb-6 md:mb-0">
                    <h3 class="text-xl font-bold mb-4">Sursawa Khasi</h3>
                    <p class="text-gray-400">Your source for Khasi music lyrics and community.</p>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-8">
                    <div>
                        <h4 class="text-lg font-semibold mb-3">Quick Links</h4>
                        <ul class="space-y-2">
                            <li><a href="index.php" class="text-gray-400 hover:text-white transition">Home</a></li>
                            <li><a href="lyrics.php" class="text-gray-400 hover:text-white transition">Lyrics</a></li>
                            <li><a href="news.php" class="text-gray-400 hover:text-white transition">News</a></li>
                            <li><a href="about.php" class="text-gray-400 hover:text-white transition">About</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-lg font-semibold mb-3">Community</h4>
                        <ul class="space-y-2">
                            <li><a href="chat.php" class="text-gray-400 hover:text-white transition">Chat Rooms</a></li>
                            <li><a href="artist-chats.php" class="text-gray-400 hover:text-white transition">Artist Chats</a></li>
                            <li><a href="artists.php" class="text-gray-400 hover:text-white transition">Artists</a></li>
                            <li><a href="contact.php" class="text-gray-400 hover:text-white transition">Contact Us</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-6 flex flex-col md:flex-row justify-between items-center">
                <p class="text-gray-400">&copy; <?php echo date('Y'); ?> Sursawa Khasi. All rights reserved.</p>
                <div class="flex space-x-4 mt-4 md:mt-0">
                    <a href="#" class="text-gray-400 hover:text-white transition"><i class="material-icons">facebook</i></a>
                    <a href="#" class="text-gray-400 hover:text-white transition"><i class="material-icons">whatsapp</i></a>
                    <a href="#" class="text-gray-400 hover:text-white transition"><i class="material-icons">email</i></a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
