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
    <title>Privacy Policy - Sursawa Khasi</title>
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
            <h1 class="text-4xl font-bold text-center text-slate-800 mb-3">Privacy Policy</h1>
            <p class="text-slate-500 text-center text-sm font-light">Last Updated: May 26, 2025</p>
        </div>
        
        <!-- Main content with glassmorphism effect -->
        <div class="relative bg-white/60 backdrop-blur-md rounded-xl shadow-xl border border-slate-200/50 p-8 md:p-10 max-w-4xl mx-auto">
            <!-- Decorative elements -->
            <div class="absolute -top-4 -left-4 w-24 h-24 bg-[#4EC9D3]/10 rounded-full blur-2xl"></div>
            <div class="absolute -bottom-8 -right-8 w-32 h-32 bg-[#4EC9D3]/10 rounded-full blur-3xl"></div>
            
            <!-- Content -->
            <div class="relative z-10 legal-section prose prose-slate max-w-none">
                <p>At Sursawa Khasi, we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our website and services.</p>
                
                <h2>1. Information We Collect</h2>
                
                <h3>1.1 Personal Information</h3>
                <p>We may collect personal information that you voluntarily provide to us when you:</p>
                <ul>
                    <li>Register for an account</li>
                    <li>Subscribe to our premium services</li>
                    <li>Participate in chat rooms</li>
                    <li>Contact our customer support</li>
                    <li>Respond to surveys or promotions</li>
                </ul>
                <p>The personal information we may collect includes:</p>
                <ul>
                    <li>Name</li>
                    <li>Email address</li>
                    <li>Payment information</li>
                    <li>Profile information</li>
                    <li>Communication preferences</li>
                </ul>
                
                <h3>1.2 Usage Information</h3>
                <p>We may automatically collect certain information about your device and how you interact with our Services, including:</p>
                <ul>
                    <li>IP address</li>
                    <li>Browser type</li>
                    <li>Operating system</li>
                    <li>Pages visited</li>
                    <li>Time and date of visits</li>
                    <li>Referring website</li>
                    <li>Other browsing statistics</li>
                </ul>
                
                <h3>1.3 Chat Content</h3>
                <p>We collect and store the content of messages sent through our chat features to provide and improve our Services.</p>
                
                <h2>2. How We Use Your Information</h2>
                <p>We may use the information we collect for various purposes, including to:</p>
                <ul>
                    <li>Provide, maintain, and improve our Services</li>
                    <li>Process transactions and send related information</li>
                    <li>Send administrative messages, updates, and security alerts</li>
                    <li>Respond to your comments, questions, and requests</li>
                    <li>Provide customer support</li>
                    <li>Monitor and analyze trends, usage, and activities</li>
                    <li>Detect, prevent, and address technical issues</li>
                    <li>Personalize your experience</li>
                    <li>Comply with legal obligations</li>
                </ul>
                
                <h2>3. How We Share Your Information</h2>
                <p>We may share your information in the following circumstances:</p>
                
                <h3>3.1 With Service Providers</h3>
                <p>We may share your information with third-party vendors, service providers, and other partners who help us provide and improve our Services, such as payment processors, hosting providers, and analytics providers.</p>
                
                <h3>3.2 For Legal Reasons</h3>
                <p>We may share your information if we believe it is necessary to:</p>
                <ul>
                    <li>Comply with applicable laws, regulations, or legal processes</li>
                    <li>Protect the rights, property, and safety of Sursawa Khasi, our users, or the public</li>
                    <li>Detect, prevent, or address fraud, security, or technical issues</li>
                </ul>
                
                <h3>3.3 With Your Consent</h3>
                <p>We may share your information with third parties when you have given us your consent to do so.</p>
                
                <h2>4. Data Security</h2>
                <p>We implement appropriate technical and organizational measures to protect the security of your personal information. However, please be aware that no method of transmission over the Internet or method of electronic storage is 100% secure.</p>
                
                <h2>5. Your Rights and Choices</h2>
                
                <h3>5.1 Account Information</h3>
                <p>You can update, correct, or delete your account information at any time by logging into your account settings. If you wish to delete your account, please contact us.</p>
                
                <h3>5.2 Communications Preferences</h3>
                <p>You can opt out of receiving promotional emails from us by following the instructions in those emails. Even if you opt out, we may still send you non-promotional emails, such as those about your account or our ongoing business relations.</p>
                
                <h3>5.3 Cookies</h3>
                <p>Most web browsers are set to accept cookies by default. You can usually choose to set your browser to remove or reject cookies. Please note that if you choose to remove or reject cookies, this could affect the availability and functionality of our Services.</p>
                
                <h2>6. Children's Privacy</h2>
                <p>Our Services are not directed to children under the age of 13, and we do not knowingly collect personal information from children under 13. If we learn that we have collected personal information from a child under 13, we will promptly delete that information.</p>
                
                <h2>7. International Data Transfers</h2>
                <p>Your information may be transferred to, and maintained on, computers located outside of your state, province, country, or other governmental jurisdiction where the data protection laws may differ from those in your jurisdiction.</p>
                
                <h2>8. Changes to This Privacy Policy</h2>
                <p>We may update this Privacy Policy from time to time. If we make material changes, we will notify you by email or by posting a notice on our website prior to the changes becoming effective. Your continued use of our Services after the effective date of the revised Privacy Policy constitutes your acceptance of the changes.</p>
                
                <h2>9. Contact Us</h2>
                <p>If you have any questions about this Privacy Policy, please contact us at:</p>
                <p>Email: privacy@sursawakhasi.com<br>
                Address: Shillong, Meghalaya, India</p>
            </div>
            
            <div class="mt-8 text-center">
                <a href="terms-of-service.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium">View our Terms of Service</a>
            </div>
        </div>
    </div>
    
    <!-- Include the footer -->
    <?php include 'components/footer.php'; ?>
</body>
</html>
