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
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0" name="viewport"/>
    <title>Sursawa Khasi - Lyrics for Every Mood</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700&amp;family=Montserrat:wght@300;400;500;600;700;800" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        /* Page transition animations */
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
        
        /* Original styles */
        .hover-invert:hover {
            background-color: #4EC9D3;
            color: white;
            border-color: white;
        }
        .hover-invert:hover span {
            color: white;
        }
        .social-icon:hover {
            transform: scale(1.1);
            filter: brightness(1.2);
        }
        .glassmorphism {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.15);
        }
        @keyframes levitate {
            0%,
            100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-8px);
            }
        }
        .levitate-on-hover:hover {
            animation: levitate 1.5s ease-in-out infinite;
        }
        .logo-container,
        .title-container,
        .enter-button-container,
        .social-icons-container {
            transition: transform 0.3s ease-out;
        }
        body {
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .sound-wave {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            height: 50px;
            margin-top: 20px;
            gap: 4px;
        }
        .sound-wave span {
            display: block;
            width: 5px;
            background-color: rgba(255, 255, 255, 0.7);
            animation: wave 1.2s infinite ease-in-out;
            border-radius: 2px;
        }
        .sound-wave span:nth-child(1) { animation-delay: 0.1s; height: 15px; }
        .sound-wave span:nth-child(2) { animation-delay: 0.2s; height: 25px; }
        .sound-wave span:nth-child(3) { animation-delay: 0.3s; height: 35px; }
        .sound-wave span:nth-child(4) { animation-delay: 0.4s; height: 25px; }
        .sound-wave span:nth-child(5) { animation-delay: 0.5s; height: 15px; }
        .sound-wave span:nth-child(6) { animation-delay: 0.6s; height: 20px; }
        .sound-wave span:nth-child(7) { animation-delay: 0.7s; height: 30px; }
        @keyframes wave {
            0%, 100% { transform: scaleY(0.3); }
            50% { transform: scaleY(1); }
        }
        .interactive-element:hover .sound-wave span {
            animation-play-state: running;
            background-color: white;
        }
        .interactive-element .sound-wave span {
             animation-play-state: paused;
        }
        
        /* Mobile responsive adjustments */
        @media (max-width: 640px) {
            .glassmorphism {
                border-radius: 15px;
                padding: 1.5rem !important;
            }
            
            .sound-wave {
                height: 40px;
                margin-top: 10px;
            }
            
            .sound-wave span {
                width: 4px;
            }
            
            .enter-button-container {
                flex-direction: column;
                width: 100%;
            }
            
            .enter-button-container a {
                width: 100%;
                margin-bottom: 0.75rem;
            }
        }
        
        /* Mobile menu */
        .mobile-menu {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #4EC9D3;
            z-index: 1000;
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }
        
        .mobile-menu.active {
            transform: translateX(0);
        }
        
        /* Hamburger menu animation */
        .hamburger {
            width: 24px;
            height: 18px;
            position: relative;
            cursor: pointer;
        }
        
        .hamburger span {
            display: block;
            position: absolute;
            height: 2px;
            width: 100%;
            background: white;
            border-radius: 2px;
            opacity: 1;
            left: 0;
            transform: rotate(0deg);
            transition: .25s ease-in-out;
        }
        
        .hamburger span:nth-child(1) {
            top: 0px;
        }
        
        .hamburger span:nth-child(2), .hamburger span:nth-child(3) {
            top: 8px;
        }
        
        .hamburger span:nth-child(4) {
            top: 16px;
        }
        
        .hamburger.open span:nth-child(1) {
            top: 8px;
            width: 0%;
            left: 50%;
        }
        
        .hamburger.open span:nth-child(2) {
            transform: rotate(45deg);
        }
        
        .hamburger.open span:nth-child(3) {
            transform: rotate(-45deg);
        }
        
        .hamburger.open span:nth-child(4) {
            top: 8px;
            width: 0%;
            left: 50%;
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-sky-50 to-slate-100 selection:bg-sky-500/10 selection:text-sky-600" style='font-family: "Inter", sans-serif;'>
    
    <!-- Page transition element -->
    <div class="page-transition"></div>
    
    <!-- Include universal navbar -->
    <?php include 'components/universal_navbar.php'; ?>
    
    <!-- Main content -->
    <div class="bg-[#4EC9D3] py-10 md:py-16 flex flex-col items-center justify-center px-4">
        <div class="w-full max-w-3xl p-6 sm:p-8 md:p-12 glassmorphism mx-auto">
            <div class="w-full flex flex-col items-center text-center">
                <!-- Animated Logo -->
                <div class="flex justify-center">
                    <div class="scale-75 sm:scale-100 origin-center">
                        <?php $logo_variant = 'teal'; include 'components/logo.php'; ?>
                    </div>
                </div>
                <div class="w-full text-center -mt-4 mb-6 md:mb-8">
                    <p class="text-white text-xl md:text-2xl font-normal tracking-widest uppercase" style="letter-spacing: 0.2em; font-family: 'Montserrat', sans-serif; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">Ioh ia ki lyrics jingrwai Khasi</p>
                </div>
                
                <!-- Sound wave animation -->
                <div class="interactive-element my-4 md:my-6">
                    <div class="sound-wave">
                        <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                    </div>
                </div>
                
                <!-- Main heading -->
                <div class="mb-8 md:mb-12 px-4 text-white max-w-3xl mx-auto">
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-center mb-4 md:mb-6 leading-tight" style="font-family: 'Montserrat', sans-serif; font-weight: 800; letter-spacing: -0.03em;">
                        Original Khasi Lyrics
                    </h1>
                    <p class="text-base md:text-lg text-center text-white/90 leading-relaxed max-w-2xl mx-auto mb-6 md:mb-8" style="font-family: 'Montserrat', sans-serif; font-weight: 300; line-height: 1.7;">
                        Ioh ia ki lyrics jong ki jingrwai bad ki sur ba la pynmih da ki artists jong ka jylla <span class="font-medium text-white"> Meghalaya.</span>
                    </p>
                </div>
                
                <!-- Search bar (new addition) -->
                <div class="w-full max-w-md mx-auto mb-8">
                    <form action="lyrics.php" method="GET" class="relative">
                        <input type="text" name="search" placeholder="Search for lyrics..." class="w-full h-12 md:h-14 pl-12 pr-4 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 text-white placeholder-white/60 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <button type="submit" class="absolute left-4 top-1/2 transform -translate-y-1/2 text-white/70">
                            <span class="material-icons">search</span>
                        </button>
                    </form>
                </div>
                
                <!-- Action buttons -->
                <div class="w-full flex flex-col sm:flex-row items-center justify-center gap-4 md:gap-6 mb-8 md:mb-12 enter-button-container">
                    <a href="lyrics.php" class="lyrics-button relative overflow-hidden transition-all duration-300 ease-in-out w-full sm:w-auto sm:min-w-[200px] cursor-pointer flex items-center justify-center rounded-full h-14 md:h-16 px-8 bg-white text-[#4EC9D3] text-lg md:text-xl font-semibold leading-normal tracking-wide group active:scale-95 hover:bg-[#4EC9D3] hover:text-white border-2 border-white hover:shadow-lg hover:shadow-[#4EC9D3]/30" style="font-family: 'Montserrat', sans-serif; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); -webkit-tap-highlight-color: transparent; touch-action: manipulation;">
                        <span class="absolute inset-0 w-full h-full bg-white/20 opacity-0 group-hover:opacity-100 group-active:opacity-100 transition-opacity duration-200"></span>
                        <span class="relative z-10 flex items-center">
                            <span class="truncate">Lyrics</span>
                            <span class="material-icons ml-2 transform group-hover:translate-x-1 group-active:translate-x-1 transition-transform duration-300">arrow_forward</span>
                        </span>
                    </a>
                    <a href="about.php" class="relative overflow-hidden transition-all duration-300 ease-in-out w-full sm:w-auto sm:min-w-[200px] cursor-pointer flex items-center justify-center rounded-full h-14 md:h-16 px-8 bg-transparent text-white text-lg md:text-xl font-semibold leading-normal tracking-wide border-2 border-white group active:scale-95 hover:bg-white hover:text-[#4EC9D3] hover:shadow-lg hover:shadow-white/20" style="font-family: 'Montserrat', sans-serif; -webkit-tap-highlight-color: transparent; touch-action: manipulation;">
                        <span class="absolute inset-0 w-full h-full bg-white/10 opacity-0 group-hover:opacity-100 group-active:opacity-100 transition-opacity duration-200"></span>
                        <span class="relative z-10 flex items-center">
                            <span class="truncate">Shaphang Jong Ngi</span>
                            <span class="material-icons ml-2 transform group-hover:translate-x-1 group-active:translate-x-1 transition-transform duration-300">info</span>
                        </span>
                    </a>
                </div>
                
                <style>
                    /* Add touch feedback for mobile devices */
                    .lyrics-button:active {
                        transform: scale(0.98) !important;
                    }
                    /* Ensure buttons are tappable on mobile */
                    @media (max-width: 640px) {
                        .lyrics-button {
                            min-height: 56px;
                        }
                    }
                </style>
                
                
                <!-- Footer section -->
                <div class="mt-8 md:mt-16 text-white/60">
                    <div class="flex flex-col items-center justify-center space-y-4">
                        <div class="w-12 h-px bg-white/20"></div>
                        <p class="text-center text-sm tracking-wide" style="font-family: 'Montserrat', sans-serif;">
                            &copy; <?php echo date('Y'); ?> Sursawa. Baroh ki jingai hukum la kiew.
                        </p>
                    </div>
                </div>
                
                <!-- Social media links -->
                <div class="flex justify-center space-x-4 md:space-x-8 mt-6 md:mt-8">
                    <a href="#" class="group relative w-10 h-10 flex items-center justify-center rounded-full bg-white/5 backdrop-blur-sm transition-all duration-300 hover:bg-white/10 hover:scale-110" aria-label="Instagram">
                        <svg class="w-5 h-5 text-white/80 group-hover:text-white transition-colors" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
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
            </div>
        </div>
    </div>

    <!-- Include footer -->
    <?php include 'components/footer.php'; ?>

    <!-- Page transition script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Page transition functionality
            const pageTransition = document.querySelector('.page-transition');
            if (!pageTransition) return;
            
            // Function to handle navigation
            function handleNavigation(e) {
                // Skip if this is a mobile nav link
                if (this.closest('.md\:hidden')) {
                    return true; // Allow default navigation
                }
                
                const href = this.getAttribute('href');
                // Skip if already handled or external link
                if (this.dataset.navigationHandled || 
                    !href || 
                    href.startsWith('#') || 
                    href.includes('://') || 
                    href.startsWith('javascript')) {
                    return true;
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
                
                return false;
            }
            
            // Add click event listeners to all links that aren't in mobile nav
            function setupLinks() {
                const links = document.querySelectorAll('a[href]:not([href^="#"]):not([href^="javascript"]):not([href*="://"]):not(.mobile-nav-link)');
                links.forEach(link => {
                    // Remove existing to avoid duplicates
                    link.removeEventListener('click', handleNavigation);
                    link.addEventListener('click', handleNavigation);
                });
            }
            
            // Initial setup
            setupLinks();
            
            // Also handle any dynamically added links
            const observer = new MutationObserver((mutations) => {
                let shouldUpdate = false;
                
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length) {
                        shouldUpdate = true;
                    }
                });
                
                if (shouldUpdate) {
                    setupLinks();
                }
            });
            
            // Start observing the document with the configured parameters
            observer.observe(document.body, { 
                childList: true, 
                subtree: true 
            });
            
            // Clean up observer when leaving the page
            window.addEventListener('beforeunload', () => {
                observer.disconnect();
            });
        });
    </script>
</body>
</html>