<?php
// Start session
session_start();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];

// Contact information
$contact_email = 'info@sursawakhasi.com';
$social_media = [
    'facebook' => 'https://facebook.com/sursawakhasi',
    'instagram' => 'https://instagram.com/sursawakhasi',
    'twitter' => 'https://twitter.com/sursawakhasi',
    'whatsapp' => '+91 9876543210'
];

// Support categories
$support_categories = [
    [
        'title' => 'Account Issues',
        'icon' => 'account_circle',
        'description' => 'Having trouble with your account? We can help with login problems, account recovery, and profile updates.'
    ],
    [
        'title' => 'Billing & Payments',
        'icon' => 'payments',
        'description' => 'Questions about your subscription, payment methods, or billing history? Our team can assist you.'
    ],
    [
        'title' => 'Technical Support',
        'icon' => 'headphones',
        'description' => 'Experiencing technical issues with our website or features? Our technical team is ready to help.'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Support - Sursawa Khasi</title>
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
            transform: translateY(-8px);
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
        
        /* Support card styles */
        .support-card {
            transition: all 0.3s ease;
        }
        
        .support-card:hover {
            transform: translateY(-5px);
        }
        
        .support-icon {
            background: linear-gradient(135deg, rgba(78, 201, 211, 0.2), rgba(78, 201, 211, 0.3));
            color: #4EC9D3;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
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
        <!-- Header section with decorative element -->
        <div class="relative mb-16 fade-in-up" style="animation-delay: 0.1s;">
            <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-16 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
            <h1 class="text-4xl font-bold text-center mb-3 text-slate-800">Support Center</h1>
            <p class="text-center text-slate-500 max-w-2xl mx-auto">Need help with something? Our support team is here to assist you with any issues or questions you may have.</p>
        </div>
        
        <!-- Support categories -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16 fade-in-up" style="animation-delay: 0.3s;">
            <div class="glass-card p-6 support-card">
                <div class="flex items-center mb-4">
                    <div class="support-icon">
                        <span class="material-icons">account_circle</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800">Account Issues</h3>
                </div>
                <p class="text-slate-600 text-sm mb-4">Having trouble with your account? We can help with login problems, account recovery, and profile updates.</p>
                <a href="#support-form" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Get help</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
            
            <div class="glass-card p-6 support-card">
                <div class="flex items-center mb-4">
                    <div class="support-icon">
                        <span class="material-icons">payments</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800">Billing & Payments</h3>
                </div>
                <p class="text-slate-600 text-sm mb-4">Questions about your subscription, payment methods, or billing history? Our team can assist you.</p>
                <a href="#support-form" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Get help</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
            
            <div class="glass-card p-6 support-card">
                <div class="flex items-center mb-4">
                    <div class="support-icon">
                        <span class="material-icons">headphones</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800">Technical Support</h3>
                </div>
                <p class="text-slate-600 text-sm mb-4">Experiencing technical issues with our website or features? Our technical team is ready to help.</p>
                <a href="#support-form" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Get help</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
        </div>
        
        <!-- Contact Information Section -->
        <div id="contact-info" class="relative glass-card p-8 md:p-10 mb-16 fade-in-up" style="animation-delay: 0.5s;">
            <!-- Decorative elements -->
            <div class="absolute -top-6 -right-6 w-20 h-20 bg-[#4EC9D3]/10 rounded-full blur-xl"></div>
            <div class="absolute -bottom-6 -left-6 w-24 h-24 bg-[#4EC9D3]/10 rounded-full blur-xl"></div>
            
            <div class="relative z-10">
                <h2 class="text-2xl font-bold mb-3 text-slate-800 flex items-center">
                    <span class="material-icons text-[#4EC9D3] mr-2">support_agent</span>
                    Contact Support
                </h2>
                <p class="text-slate-600 mb-8 text-sm leading-relaxed">If you need assistance with any issues, please reach out to us using one of the following contact methods:</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <!-- Email Contact -->
                    <div class="glass-card p-6 hover:shadow-lg transition-all duration-300">
                        <div class="flex items-start">
                            <div class="bg-[#4EC9D3]/10 p-3 rounded-full mr-4">
                                <span class="material-icons text-[#4EC9D3]">email</span>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-800 mb-2">Email Support</h3>
                                <p class="text-slate-600 text-sm mb-3">Send us an email and we'll respond within 24 hours.</p>
                                <a href="mailto:<?php echo $contact_email; ?>" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium transition-colors">
                                    <?php echo $contact_email; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- WhatsApp Contact -->
                    <div class="glass-card p-6 hover:shadow-lg transition-all duration-300">
                        <div class="flex items-start">
                            <div class="bg-green-100 p-3 rounded-full mr-4">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-600" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                                    <path d="M12 0C5.373 0 0 5.373 0 12c0 6.628 5.373 12 12 12 6.628 0 12-5.373 12-12 0-6.628-5.373-12-12-12zm.029 18.88a7.947 7.947 0 0 1-3.77-.97l-4.179 1.096 1.115-4.076a7.896 7.896 0 0 1-1.056-3.93c0-4.365 3.552-7.916 7.917-7.916 4.365 0 7.916 3.551 7.916 7.916 0 4.366-3.551 7.917-7.916 7.917l-.027-.037z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-800 mb-2">WhatsApp Support</h3>
                                <p class="text-slate-600 text-sm mb-3">Message us directly for faster support.</p>
                                <a href="https://wa.me/<?php echo str_replace(['+', ' '], ['', ''], $social_media['whatsapp']); ?>" target="_blank" class="text-green-600 hover:text-green-700 font-medium transition-colors">
                                    <?php echo $social_media['whatsapp']; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Social Media Contacts -->
                <div class="mt-8">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Connect With Us</h3>
                    <div class="flex space-x-4">
                        <a href="<?php echo $social_media['facebook']; ?>" target="_blank" class="bg-blue-100 text-blue-600 hover:bg-blue-600 hover:text-white p-3 rounded-full transition-all duration-300">
                            <span class="material-icons">facebook</span>
                        </a>
                        <a href="<?php echo $social_media['instagram']; ?>" target="_blank" class="bg-pink-100 text-pink-600 hover:bg-gradient-to-r hover:from-pink-500 hover:to-purple-500 hover:text-white p-3 rounded-full transition-all duration-300">
                            <span class="material-icons">photo_camera</span>
                        </a>
                        <a href="<?php echo $social_media['twitter']; ?>" target="_blank" class="bg-black text-white p-3 rounded-full transition-all duration-300 hover:bg-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        

        
        <!-- FAQ Section -->
        <div class="mb-16 fade-in-up" style="animation-delay: 0.7s;">
            <div class="relative mb-10">
                <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-12 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
                <h2 class="text-2xl font-bold text-center mb-3 text-slate-800">Frequently Asked Support Questions</h2>
                <p class="text-center text-slate-500 max-w-2xl mx-auto mb-8">Find answers to common support questions</p>
            </div>
            
            <div class="max-w-4xl mx-auto space-y-4">
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <h3 class="text-lg font-semibold mb-2 text-slate-800 flex items-center">
                        <span class="material-icons text-[#4EC9D3] mr-2">help_outline</span>
                        How do I reset my password?
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">To reset your password, click on the "Forgot Password" link on the login page. You'll receive an email with instructions to create a new password.</p>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <h3 class="text-lg font-semibold mb-2 text-slate-800 flex items-center">
                        <span class="material-icons text-[#4EC9D3] mr-2">help_outline</span>
                        How do I cancel my subscription?
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">You can cancel your subscription by going to your Account Settings, selecting the Subscription tab, and clicking on "Cancel Subscription". Your subscription will remain active until the end of the current billing period.</p>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <h3 class="text-lg font-semibold mb-2 text-slate-800 flex items-center">
                        <span class="material-icons text-[#4EC9D3] mr-2">help_outline</span>
                        Why can't I access premium content?
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">If you're having trouble accessing premium content, please check that your subscription is active and that you're logged in with the correct account. If the issue persists, contact our support team.</p>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <h3 class="text-lg font-semibold mb-2 text-slate-800 flex items-center">
                        <span class="material-icons text-[#4EC9D3] mr-2">help_outline</span>
                        How long does it take to get a response from support?
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">We aim to respond to all support requests within 24 hours. For urgent issues, we typically respond much faster during our business hours (9 AM to 6 PM IST, Monday through Friday).</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>
