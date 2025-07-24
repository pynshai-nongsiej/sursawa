<?php
// Start session
session_start();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];
include 'components/header.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - Sursawa Khasi</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
        }
        .premium-tag {
            background-color: #FFD700;
            color: #000;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
        }
        .legal-section h2 {
            color: #4EC9D3;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
        }
        .legal-section h3 {
            color: #333;
            margin-top: 1.25rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .legal-section p, .legal-section ul {
            margin-bottom: 1rem;
        }
        .legal-section ul {
            list-style-type: disc;
            padding-left: 2rem;
        }
        .legal-section ol {
            list-style-type: decimal;
            padding-left: 2rem;
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100 selection:bg-sky-500/10 selection:text-sky-600" style='font-family: "Inter", sans-serif;'>
    
    <div class="container mx-auto px-4 py-12">
        <!-- Header with decorative elements -->
        <div class="relative mb-12">
            <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-16 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
            <h1 class="text-4xl font-bold text-center text-slate-800 mb-3">Terms of Service</h1>
            <p class="text-slate-500 text-center text-sm font-light">Last Updated: May 26, 2025</p>
        </div>
        
        <!-- Main content with glassmorphism effect -->
        <div class="relative bg-white/60 backdrop-blur-md rounded-xl shadow-xl border border-slate-200/50 p-8 md:p-10 max-w-4xl mx-auto">
            <!-- Decorative elements -->
            <div class="absolute -top-4 -left-4 w-24 h-24 bg-[#4EC9D3]/10 rounded-full blur-2xl"></div>
            <div class="absolute -bottom-8 -right-8 w-32 h-32 bg-[#4EC9D3]/10 rounded-full blur-3xl"></div>
            
            <!-- Content -->
            <div class="relative z-10 legal-section prose prose-slate max-w-none">
                <p class="text-lg font-light text-slate-600 leading-relaxed mb-8">Welcome to Sursawa Khasi. Please read these Terms of Service ("Terms") carefully before using our website and services.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">1</span>
                    Acceptance of Terms
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">By accessing or using the Sursawa Khasi website, mobile applications, or any other services provided by Sursawa Khasi (collectively, the "Services"), you agree to be bound by these Terms. If you do not agree to these Terms, please do not use our Services.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">2</span>
                    Description of Services
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">Sursawa Khasi provides a platform for users to access Khasi music lyrics, chat with other users and artists, and subscribe to premium content. Our Services may include:</p>
                <ul class="list-none space-y-2 ml-11 mt-4">
                    <li class="flex items-start">
                        <span class="material-icons text-[#4EC9D3] text-sm mr-2 mt-1">check_circle</span>
                        <span class="text-slate-600">Access to Khasi song lyrics</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-[#4EC9D3] text-sm mr-2 mt-1">check_circle</span>
                        <span class="text-slate-600">Public chat rooms for users</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-[#4EC9D3] text-sm mr-2 mt-1">check_circle</span>
                        <span class="text-slate-600">Artist chat rooms for interaction with Khasi artists</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-[#4EC9D3] text-sm mr-2 mt-1">check_circle</span>
                        <span class="text-slate-600">Premium subscription options for exclusive content</span>
                    </li>
                </ul>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">3</span>
                    User Accounts
                </h2>
                <h3 class="text-lg font-medium text-slate-700 mt-6 mb-3 ml-11">3.1 Registration</h3>
                <p class="text-slate-600 leading-relaxed ml-11">To access certain features of our Services, you must register for an account. You agree to provide accurate, current, and complete information during the registration process and to update such information to keep it accurate, current, and complete.</p>
                
                <h3 class="text-lg font-medium text-slate-700 mt-6 mb-3 ml-11">3.2 Account Security</h3>
                <p class="text-slate-600 leading-relaxed ml-11">You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account. You agree to notify us immediately of any unauthorized use of your account or any other breach of security.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">4</span>
                    User Conduct
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">You agree not to use the Services to:</p>
                <ul class="list-none space-y-2 ml-11 mt-4">
                    <li class="flex items-start">
                        <span class="material-icons text-red-400 text-sm mr-2 mt-1">cancel</span>
                        <span class="text-slate-600">Violate any applicable laws or regulations</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-red-400 text-sm mr-2 mt-1">cancel</span>
                        <span class="text-slate-600">Infringe the rights of others</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-red-400 text-sm mr-2 mt-1">cancel</span>
                        <span class="text-slate-600">Post or transmit content that is harmful, offensive, or inappropriate</span>
                    </li>
                    <li class="flex items-start">
                        <span class="material-icons text-red-400 text-sm mr-2 mt-1">cancel</span>
                        <span class="text-slate-600">Engage in any activity that could harm our Services or other users</span>
                    </li>
                </ul>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">5</span>
                    Premium Subscriptions
                </h2>
                <h3 class="text-lg font-medium text-slate-700 mt-6 mb-3 ml-11">5.1 Subscription Plans</h3>
                <p class="text-slate-600 leading-relaxed ml-11">Sursawa Khasi offers premium subscription plans that provide access to exclusive content and features. The details of each subscription plan, including pricing and benefits, are available on our website.</p>
                
                <h3 class="text-lg font-medium text-slate-700 mt-6 mb-3 ml-11">5.2 Billing and Cancellation</h3>
                <p class="text-slate-600 leading-relaxed ml-11">By subscribing to a premium plan, you authorize us to charge the applicable fees to your payment method. Subscription fees are non-refundable except as required by law. You may cancel your subscription at any time, and your subscription will remain active until the end of the current billing period.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">6</span>
                    Intellectual Property
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">All content on the Services, including but not limited to text, graphics, logos, icons, images, audio clips, and software, is the property of Sursawa Khasi or its content suppliers and is protected by copyright, trademark, and other intellectual property laws.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">7</span>
                    Disclaimer of Warranties
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11 uppercase text-xs tracking-wide font-medium">THE SERVICES ARE PROVIDED "AS IS" AND "AS AVAILABLE" WITHOUT WARRANTIES OF ANY KIND, EITHER EXPRESS OR IMPLIED. TO THE FULLEST EXTENT PERMISSIBLE UNDER APPLICABLE LAW, SURSAWA KHASI DISCLAIMS ALL WARRANTIES, EXPRESS OR IMPLIED, INCLUDING, BUT NOT LIMITED TO, IMPLIED WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE, AND NON-INFRINGEMENT.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">8</span>
                    Limitation of Liability
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11 uppercase text-xs tracking-wide font-medium">IN NO EVENT SHALL SURSAWA KHASI BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, CONSEQUENTIAL, OR PUNITIVE DAMAGES, INCLUDING WITHOUT LIMITATION, LOSS OF PROFITS, DATA, USE, GOODWILL, OR OTHER INTANGIBLE LOSSES, RESULTING FROM YOUR ACCESS TO OR USE OF OR INABILITY TO ACCESS OR USE THE SERVICES.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">9</span>
                    Indemnification
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">You agree to indemnify, defend, and hold harmless Sursawa Khasi and its officers, directors, employees, agents, and licensors from and against any and all claims, liabilities, damages, losses, costs, expenses, or fees (including reasonable attorneys' fees) that arise from or relate to your use or misuse of the Services or your violation of these Terms.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">10</span>
                    Modifications to Terms
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">We reserve the right to modify these Terms at any time. If we make material changes to these Terms, we will notify you by email or by posting a notice on our website. Your continued use of the Services after such notification constitutes your acceptance of the modified Terms.</p>
                
                <h2 class="text-xl font-semibold text-slate-800 mt-8 mb-4 flex items-center">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#4EC9D3]/20 text-[#4EC9D3] mr-3">11</span>
                    Governing Law
                </h2>
                <p class="text-slate-600 leading-relaxed ml-11">These Terms shall be governed by and construed in accordance with the laws of India, without regard to its conflict of law provisions.</p>
                
                <!-- Contact section -->
                <div class="mt-12 pt-8 border-t border-slate-200/50">
                    <div class="bg-[#4EC9D3]/10 rounded-lg p-6 flex flex-col md:flex-row items-center justify-between">
                        <div>
                            <h3 class="text-lg font-medium text-slate-800 mb-2">Have questions about our Terms?</h3>
                            <p class="text-slate-600">Contact our support team for clarification.</p>
                        </div>
                        <a href="contact.php" class="mt-4 md:mt-0 px-6 py-2 bg-[#4EC9D3] text-white rounded-full hover:bg-[#3ab8c4] transition-all duration-300 flex items-center">
                            <span class="material-icons text-sm mr-2">email</span>
                            Contact Us
                        </a>
                    </div>
                </div>
                
                <h2>12. Contact Information</h2>
                <p>If you have any questions about these Terms, please contact us at:</p>
                <p>Email: support@sursawakhasi.com<br>
                Address: Shillong, Meghalaya, India</p>
            </div>
            
            <div class="mt-8 text-center">
                <a href="privacy-policy.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium">View our Privacy Policy</a>
            </div>
        </div>
    </div>
    
    <!-- Include the footer -->
    <?php include 'components/footer.php'; ?>
</body>
</html>
