<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

include 'components/header.php';

// Process contact form submission
$message_sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate form data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // In a production environment, you would save to database and/or send an email
        // For now, we'll just simulate a successful submission
        $message_sent = true;
        
        // Reset form fields after successful submission
        $name = $email = $subject = $message = '';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Contact Us - Sursawa Khasi</title>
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
        
        /* Contact icon styles */
        .contact-icon {
            background: linear-gradient(135deg, rgba(78, 201, 211, 0.2), rgba(78, 201, 211, 0.3));
            color: #4EC9D3;
            border-radius: 50%;
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            position: relative;
            z-index: 1;
            transition: transform 0.3s ease;
        }
        
        .contact-icon::before {
            content: '';
            position: absolute;
            inset: -5px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(78, 201, 211, 0.1), rgba(78, 201, 211, 0.05));
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .glass-card:hover .contact-icon {
            transform: scale(1.1);
        }
        
        .glass-card:hover .contact-icon::before {
            opacity: 1;
        }
        
        /* Social icon styles */
        .social-icon {
            background: rgba(78, 201, 211, 0.8);
            color: white;
            border-radius: 50%;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .social-icon::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .social-icon:hover {
            transform: translateY(-5px) scale(1.1);
            background: rgba(58, 184, 196, 0.9);
            box-shadow: 0 10px 20px rgba(58, 184, 196, 0.3);
        }
        
        .social-icon:hover::after {
            opacity: 1;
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
        
        .stagger-animation > * {
            opacity: 0;
            animation: fadeInUp 0.7s cubic-bezier(0.23, 1, 0.32, 1) forwards;
        }
        
        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.25s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.4s; }
        .stagger-animation > *:nth-child(4) { animation-delay: 0.55s; }
        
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
    </style>
</head>
<body class="min-h-screen bg-gradient-to-b from-sky-50 to-slate-100">
    <!-- Decorative blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-12 relative z-10">
        <!-- Header section with decorative element -->
        <div class="relative mb-16 fade-in-up" style="animation-delay: 0.1s;">
            <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-16 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
            <h1 class="text-4xl font-bold text-center mb-3 text-slate-800">Contact Us</h1>
            <p class="text-center text-slate-500 max-w-2xl mx-auto">We'd love to hear from you! Get in touch with the Sursawa Khasi team for any questions, suggestions, or collaborations.</p>
        </div>
        
        <!-- Contact Information Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-16 stagger-animation">
            <div class="glass-card p-6 text-center">
                <div class="contact-icon">
                    <i class="material-icons" style="font-size: 2rem;">email</i>
                </div>
                <h3 class="text-lg font-semibold mb-2 text-slate-800">Email</h3>
                <p class="text-slate-600 mb-4 text-sm">Reach out to our team via email</p>
                <a href="mailto:info@sursawakhasi.com" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>info@sursawakhasi.com</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
            
            <div class="glass-card p-6 text-center">
                <div class="contact-icon">
                    <i class="material-icons" style="font-size: 2rem;">chat</i>
                </div>
                <h3 class="text-lg font-semibold mb-2 text-slate-800">WhatsApp</h3>
                <p class="text-slate-600 mb-4 text-sm">Join our WhatsApp channel</p>
                <a href="https://whatsapp.com/channel/sursawakhasi" target="_blank" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Connect with us</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
            
            <div class="glass-card p-6 text-center">
                <div class="contact-icon">
                    <i class="material-icons" style="font-size: 2rem;">facebook</i>
                </div>
                <h3 class="text-lg font-semibold mb-2 text-slate-800">Facebook</h3>
                <p class="text-slate-600 mb-4 text-sm">Follow our Facebook page</p>
                <a href="https://facebook.com/sursawakhasi" target="_blank" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Follow us</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
            
            <div class="glass-card p-6 text-center">
                <div class="contact-icon">
                    <i class="material-icons" style="font-size: 2rem;">support_agent</i>
                </div>
                <h3 class="text-lg font-semibold mb-2 text-slate-800">Support</h3>
                <p class="text-slate-600 mb-4 text-sm">Need help with something?</p>
                <a href="support.php" class="inline-flex items-center text-[#4EC9D3] hover:text-[#3ab8c4] font-medium text-sm transition-all duration-300 hover:translate-x-1">
                    <span>Get support</span>
                    <span class="material-icons text-sm ml-1">arrow_forward</span>
                </a>
            </div>
        </div>
        
        <!-- Contact Form Section -->
        <div class="relative glass-card p-8 md:p-10 mb-16 fade-in-up" style="animation-delay: 0.3s;">
            <!-- Decorative elements -->
            <div class="absolute -top-6 -right-6 w-20 h-20 bg-[#4EC9D3]/10 rounded-full blur-xl"></div>
            <div class="absolute -bottom-6 -left-6 w-24 h-24 bg-[#4EC9D3]/10 rounded-full blur-xl"></div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10 relative z-10">
                <div>
                    <h2 class="text-2xl font-bold mb-3 text-slate-800 flex items-center">
                        <span class="material-icons text-[#4EC9D3] mr-2">mail_outline</span>
                        Send Us a Message
                    </h2>
                    <p class="text-slate-600 mb-6 text-sm leading-relaxed">Have questions, suggestions, or feedback? Fill out the form and we'll get back to you as soon as possible.</p>
                    
                    <?php if ($message_sent): ?>
                    <div class="bg-green-50/80 backdrop-blur-sm border-l-4 border-green-400 text-green-700 p-4 mb-6 rounded-r-md" role="alert">
                        <p class="font-semibold flex items-center">
                            <span class="material-icons text-green-500 mr-2 text-sm">check_circle</span>
                            Message Sent!
                        </p>
                        <p class="ml-6 text-sm">Thank you for contacting us. We'll respond to your message soon.</p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="bg-red-50/80 backdrop-blur-sm border-l-4 border-red-400 text-red-700 p-4 mb-6 rounded-r-md" role="alert">
                        <p class="font-semibold flex items-center">
                            <span class="material-icons text-red-500 mr-2 text-sm">error</span>
                            Error
                        </p>
                        <p class="ml-6 text-sm"><?php echo $error; ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>" class="space-y-5">
                        <div>
                            <label for="name" class="block text-slate-700 font-medium mb-2 text-sm">Your Name *</label>
                            <div class="relative">
                                <span class="material-icons absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400 text-sm">person</span>
                                <input type="text" id="name" name="name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                       class="glass-input w-full px-4 py-3 pl-10 rounded-lg text-sm" required>
                            </div>
                        </div>
                        
                        <div>
                            <label for="email" class="block text-slate-700 font-medium mb-2 text-sm">Email Address *</label>
                            <div class="relative">
                                <span class="material-icons absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400 text-sm">email</span>
                                <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                       class="glass-input w-full px-4 py-3 pl-10 rounded-lg text-sm" required>
                            </div>
                        </div>
                        
                        <div>
                            <label for="subject" class="block text-slate-700 font-medium mb-2 text-sm">Subject *</label>
                            <div class="relative">
                                <span class="material-icons absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400 text-sm">subject</span>
                                <input type="text" id="subject" name="subject" value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" 
                                       class="glass-input w-full px-4 py-3 pl-10 rounded-lg text-sm" required>
                            </div>
                        </div>
                        
                        <div>
                            <label for="message" class="block text-slate-700 font-medium mb-2 text-sm">Message *</label>
                            <div class="relative">
                                <span class="material-icons absolute left-3 top-3 text-slate-400 text-sm">message</span>
                                <textarea id="message" name="message" rows="5" 
                                          class="glass-input w-full px-4 py-3 pl-10 rounded-lg text-sm" required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" class="relative overflow-hidden bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] text-white font-medium py-3 px-8 rounded-full transition-all duration-300 hover:shadow-lg hover:shadow-[#4EC9D3]/30 hover:-translate-y-1 group">
                            <span class="relative z-10 flex items-center">Send Message
                                <span class="material-icons ml-2 text-sm transition-transform duration-300 group-hover:translate-x-1">send</span>
                            </span>
                            <span class="absolute inset-0 bg-white/20 transform scale-x-0 group-hover:scale-x-100 origin-left transition-transform duration-300"></span>
                        </button>
                    </form>
                </div>
                
                <div class="hidden md:block">
                    <div class="h-full flex flex-col justify-center">
                        <!-- Image with glassmorphism effect -->
                        <div class="relative mb-8 rounded-xl overflow-hidden">
                            <img src="https://images.unsplash.com/photo-1516321497487-e288fb19713f?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Contact Us" class="w-full h-64 object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#4EC9D3]/70 to-transparent backdrop-blur-[2px] flex items-end p-6">
                                <h3 class="text-white font-semibold text-xl">We're here to help</h3>
                            </div>
                        </div>
                        
                        <!-- Social media section with glassmorphism -->
                        <div class="glass-card p-6 border border-white/30">
                            <h3 class="text-xl font-semibold mb-3 text-slate-800 flex items-center">
                                <span class="material-icons text-[#4EC9D3] mr-2">public</span>
                                Connect With Us
                            </h3>
                            <p class="text-slate-600 mb-6 text-sm">Follow us on social media for the latest updates, news, and exclusive content.</p>
                            
                            <div class="flex justify-center space-x-5">
                                <a href="https://facebook.com/sursawakhasi" target="_blank" class="social-icon">
                                    <i class="material-icons">facebook</i>
                                </a>
                                <a href="https://instagram.com/sursawakhasi" target="_blank" class="social-icon">
                                    <i class="material-icons">photo_camera</i>
                                </a>
                                <a href="https://youtube.com/sursawakhasi" target="_blank" class="social-icon">
                                    <i class="material-icons">smart_display</i>
                                </a>
                                <a href="https://whatsapp.com/channel/sursawakhasi" target="_blank" class="social-icon">
                                    <i class="material-icons">chat</i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div class="mb-16 fade-in-up" style="animation-delay: 0.5s;">
            <div class="relative mb-10">
                <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 w-12 h-1 bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] rounded-full"></div>
                <h2 class="text-2xl font-bold text-center mb-3 text-slate-800">Frequently Asked Questions</h2>
                <p class="text-center text-slate-500 max-w-2xl mx-auto mb-8">Find answers to common questions about Sursawa Khasi</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-5xl mx-auto">
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <div class="flex items-start">
                        <span class="flex-shrink-0 w-10 h-10 rounded-full bg-[#4EC9D3]/20 flex items-center justify-center mr-4">
                            <span class="material-icons text-[#4EC9D3]">help_outline</span>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold mb-2 text-slate-800">How can I submit lyrics?</h3>
                            <p class="text-slate-600 text-sm leading-relaxed">You can submit lyrics by contacting us through this form or by emailing us at <span class="text-[#4EC9D3] font-medium">submissions@sursawakhasi.com</span> with the song details and lyrics.</p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <div class="flex items-start">
                        <span class="flex-shrink-0 w-10 h-10 rounded-full bg-[#4EC9D3]/20 flex items-center justify-center mr-4">
                            <span class="material-icons text-[#4EC9D3]">report_problem</span>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold mb-2 text-slate-800">How do I report incorrect lyrics?</h3>
                            <p class="text-slate-600 text-sm leading-relaxed">If you find any errors in our lyrics, please use the "Report" button on the lyrics page or contact us directly with the correct information.</p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <div class="flex items-start">
                        <span class="flex-shrink-0 w-10 h-10 rounded-full bg-[#4EC9D3]/20 flex items-center justify-center mr-4">
                            <span class="material-icons text-[#4EC9D3]">lightbulb</span>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold mb-2 text-slate-800">Can I suggest new features?</h3>
                            <p class="text-slate-600 text-sm leading-relaxed">Absolutely! We welcome all suggestions and feedback. Please use the contact form to share your ideas with us.</p>
                        </div>
                    </div>
                </div>
                
                <div class="glass-card p-6 transition-all duration-300 hover:shadow-lg">
                    <div class="flex items-start">
                        <span class="flex-shrink-0 w-10 h-10 rounded-full bg-[#4EC9D3]/20 flex items-center justify-center mr-4">
                            <span class="material-icons text-[#4EC9D3]">mic</span>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold mb-2 text-slate-800">How can artists join the platform?</h3>
                            <p class="text-slate-600 text-sm leading-relaxed">Artists interested in joining our platform can contact us at <span class="text-[#4EC9D3] font-medium">artists@sursawakhasi.com</span> with their details and we'll guide them through the process.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    
    <script>
        // Animation for staggered elements
        document.addEventListener('DOMContentLoaded', function() {
            const staggerItems = document.querySelectorAll('.stagger-animation > *');
            staggerItems.forEach(item => {
                item.style.opacity = '1';
            });
        });
    </script>
</body>
</html>
