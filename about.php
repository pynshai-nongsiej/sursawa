<?php
// Start session
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Script to hide debug buttons -->
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Shaphang Ngi - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        /* Page transition animations */
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap');
        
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
        
        body {
            background: linear-gradient(135deg, #4EC9D3 0%, #3ab8c4 100%);
            background-attachment: fixed;
            font-family: 'Montserrat', sans-serif;
        }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .feature-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6 selection:bg-white/30 selection:text-[#4EC9D3]">
    <!-- Page transition element -->
    <div class="page-transition"></div>
    
    <!-- Include decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <div class="w-full max-w-4xl p-6 sm:p-10 glassmorphism">
        <div class="w-full flex flex-col items-center">
            <!-- Logo -->
            <div class="mb-8">
                <?php $logo_variant = 'teal'; include 'components/logo.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="w-full text-white">
                <h1 class="text-4xl md:text-5xl font-bold text-center mb-8" style="font-family: 'Montserrat', sans-serif; font-weight: 800; letter-spacing: -0.03em;">
                    At Sursawa
                </h1>
                
                <!-- Mission Section -->
                <div class="mb-12">
                    <h2 class="text-2xl font-semibold mb-6 text-center" style="font-family: 'Montserrat', sans-serif;"></h2>
                    <p class="text-white/90 text-lg leading-relaxed max-w-3xl mx-auto text-center" style="font-family: 'Montserrat', sans-serif; font-weight: 300; line-height: 1.7;">
                        Our goal is to make Khasi lyrics easily accessible to everyone. Whether you're looking to learn, sing along, or simply enjoy Khasi songs, we've created a 
                        platform where you can quickly find accurate and well-organized lyrics. We're here to support music lovers, students, and anyone interested in the Khasi
                        language through simple, user-friendly tools that make discovering Khasi music easy and enjoyable.
                    </p>
                </div>
                
                <!-- Call to Action -->
                <div class="mt-12 text-center">
                    <a href="index.php" class="relative overflow-hidden transition-all duration-300 ease-in-out min-w-[200px] cursor-pointer inline-flex items-center justify-center rounded-full h-14 px-8 bg-transparent text-white text-lg font-semibold leading-normal tracking-wide border-2 border-white group hover:bg-white hover:text-[#4EC9D3] hover:shadow-lg hover:shadow-white/20">
                        <span class="absolute inset-0 w-full h-full bg-white/10 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                        <span class="relative z-10 flex items-center">
                            <span>Home</span>
                            <span class="material-icons ml-2 transform group-hover:translate-x-1 transition-transform duration-300">home</span>
                        </span>
                    </a>
                </div>
                
                <!-- Social Links -->
                <div class="flex justify-center space-x-8 mt-12">
                    <a href="#" class="group relative w-10 h-10 flex items-center justify-center rounded-full bg-white/5 backdrop-blur-sm transition-all duration-300 hover:bg-white/10 hover:scale-110" aria-label="Instagram">
                        <svg class="w-5 h-5 text-white/80 group-hover:text-white transition-colors" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 1.17.058 1.805.27 2.227.448.537.204.92.448 1.32.83.398.38.652.75.85 1.268.196.43.344.995.403 2.22.04.91.06 1.17.06 3.6s-.02 2.69-.06 3.6c-.06 1.23-.21 1.79-.402 2.22-.2.52-.45.89-.85 1.27-.4.38-.78.63-1.32.83-.42.18-1.06.39-2.227.45-1.266.06-1.645.07-4.85.07s-3.584-.012-4.85-.07c-1.17-.06-1.806-.27-2.227-.45-.54-.2-.92-.45-1.32-.83-.4-.38-.65-.75-.85-1.27-.19-.43-.34-.99-.402-2.22-.04-.91-.06-1.17-.06-3.6s.02-2.69.06-3.6c.06-1.23.21-1.79.402-2.22.2-.52.45-.89.85-1.27.4-.38.78-.63 1.32-.83.42-.18 1.06-.39 2.227-.45C8.416 2.013 8.796 2 12 2zm0 1.5c-3.17 0-3.52.01-4.77.06-.98.05-1.52.22-1.88.36-.46.18-.77.4-1.11.73-.33.34-.55.65-.73 1.11-.14.36-.31.9-.36 1.88-.05 1.25-.06 1.6-.06 4.77s.01 3.52.06 4.77c.05.98.22 1.52.36 1.88.18.46.4.77.73 1.11.34.33.65.55 1.11.73.36.14.9.31 1.88.36 1.25.05 1.6.06 4.77.06s3.52-.01 4.77-.06c.98-.05 1.52-.22 1.88-.36.46-.18.77-.4 1.11-.73.33-.34.55-.65.73-1.11.14-.36.31-.9.36-1.88.05-1.25.06-1.6.06-4.77s-.01-3.52-.06-4.77c-.05-.98-.22-1.52-.36-1.88-.18-.46-.4-.77-.73-1.11-.34-.33-.65-.55-1.11-.73-.36-.14-.9-.31-1.88-.36-1.25-.05-1.6-.06-4.77-.06zm0 2.5a5 5 0 110 10 5 5 0 010-10zm0 8.25a3.25 3.25 0 110-6.5 3.25 3.25 0 010 6.5zm8.25-10a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5z"/>
                        </svg>
                    </a>
                    <a href="#" class="group relative w-10 h-10 flex items-center justify-center rounded-full bg-white/5 backdrop-blur-sm transition-all duration-300 hover:bg-[#1877F2] hover:scale-110" aria-label="Facebook">
                        <svg class="w-5 h-5 text-white/80 group-hover:text-white transition-colors" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"></path>
                        </svg>
                    </a>
                    <a href="#" class="group relative w-10 h-10 flex items-center justify-center rounded-full bg-white/5 backdrop-blur-sm transition-all duration-300 hover:bg-[#FF0000] hover:scale-110" aria-label="YouTube">
                        <svg class="w-5 h-5 text-white/80 group-hover:text-white transition-colors" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M21.582 6.184c-.247-.922-.992-1.667-1.914-1.914C18.212 4 12 4 12 4s-6.212 0-7.668.27c-.922.247-1.667.992-1.914 1.914C2 7.642 2 12 2 12s0 4.358.27 5.816c.247.922.992 1.667 1.914 1.914C5.788 20 12 20 12 20s6.212 0 7.668-.27c.922-.247 1.667-.992 1.914-1.914C22 16.358 22 12 22 12s0-4.358-.418-5.816zM9.752 15.5V8.5l6.5 3.5-6.5 3.5z"></path>
                        </svg>
                    </a>
                </div>
                
                <!-- Copyright -->
                <div class="mt-16 text-white/60">
                    <div class="flex flex-col items-center justify-center space-y-4">
                        <div class="w-12 h-px bg-white/20"></div>
                        <p class="text-center text-sm tracking-wide" style="font-family: 'Montserrat', sans-serif;">
                            &copy; <?php echo date('Y'); ?> Sursawa. Baroh ki jingai hukum la kiew.
                        </p>
                    </div>
                </div>
            </div>
        
        </div>
    </div>

    <!-- Page transition script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href]');
            const pageTransition = document.querySelector('.page-transition');
            
            // Function to handle navigation
            function handleNavigation(e) {
                const href = this.getAttribute('href');
                // Skip if it's an anchor link, external link, or already handled
                if (!href || href.startsWith('#') || href.includes('://') || this.dataset.navigationHandled) {
                    return;
                }
                
                e.preventDefault();
                // Mark as handled to prevent multiple triggers
                this.dataset.navigationHandled = true;
                
                // Activate transition
                pageTransition.classList.add('active');
                
                // After transition completes, navigate to the page
                setTimeout(() => {
                    window.location.href = href;
                }, 700);
            }
            
            // Add click event listeners to all links
            links.forEach(link => {
                link.addEventListener('click', handleNavigation);
            });
            
            // Also handle any dynamically added links
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    mutation.addedNodes.forEach((node) => {
                        if (node.nodeName === 'A' && node.href) {
                            node.addEventListener('click', handleNavigation);
                        } else if (node.querySelectorAll) {
                            const newLinks = node.querySelectorAll('a[href]');
                            newLinks.forEach(link => {
                                link.addEventListener('click', handleNavigation);
                            });
                        }
                    });
                });
            });
            
            // Start observing the document with the configured parameters
            observer.observe(document.body, { childList: true, subtree: true });
        });
    </script>
</body>
</html>
