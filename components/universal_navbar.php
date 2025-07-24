<?php
// Check if session is started, assume it's handled by the including page
if (session_status() === PHP_SESSION_NONE) {
    // Log or handle error if session is not started, but do not attempt to start it here
    // For now, we'll just proceed, assuming the main page handles session_start()
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];
?>

<!-- CRITICAL: Ensure proper mobile viewport -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">

<!-- Navbar Styles -->
<style>
    /* Account dropdown styles */
    .account-menu {
        position: relative;
    }
    
    .account-dropdown {
        position: absolute;
        right: 0;
        margin-top: 0.5rem;
        width: 12rem;
        background-color: white;
        border-radius: 0.375rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
        z-index: 55;
        display: none;
        pointer-events: auto;
    }
    
    .account-dropdown-item {
        display: block;
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        color: #334155;
        cursor: pointer;
    }
    
    .account-dropdown-item:hover {
        background-color: #f1f5f9;
    }
    
    /* Mobile Navbar Styles */
    .mobile-navbar {
        display: none;
    }
    
    /* Add bottom padding to main content to prevent mobile navbar overlap */
    @media (max-width: 767px) {
        main {
            padding-bottom: 70px; /* Increased to accommodate the lower navbar */
            width: 100%;
            overflow-x: hidden;
        }
        
        body {
            overflow-x: hidden;
            position: relative;
            width: 100%;
        }
        
        .desktop-navbar {
            display: none;
        }
        
        .mobile-navbar {
            display: block;
        }
        
        .mobile-bottom-nav {
            position: fixed;
            bottom: 10px;
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 20px);
            max-width: 500px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 4px 0;
            height: 35px;
            box-sizing: border-box;
            margin: 0 auto;
        }
        
        .mobile-nav-links {
            display: flex;
            justify-content: space-around;
            align-items: center;
            height: 100%;
            padding: 0 4px;
            width: 100%;
        }
        
        .mobile-nav-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2px 4px;
            color: #4b5563;
            text-decoration: none;
            height: 100%;
            font-size: 0.6rem;
            border-radius: 12px;
            margin: 0;
            transition: all 0.2s ease;
            min-width: 0;
            flex: 1;
            max-width: 20%;
        }
        
        .mobile-nav-link:hover {
            background: rgba(78, 201, 211, 0.1);
        }
        
        .mobile-nav-link.active {
            color: #4EC9D3;
            background: rgba(78, 201, 211, 0.15);
            font-weight: 500;
        }
        
        .mobile-nav-link .material-icons {
            font-size: 1.2rem;
            margin-bottom: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4b5563;
            line-height: 1;
        }
        
        .account-dropdown-divider {
            border-top: 1px solid #e2e8f0;
            margin-top: 0.25rem;
            margin-bottom: 0.25rem;
        }
        
        /* Remove hover functionality to avoid conflicts */
        .account-menu:hover .account-dropdown {
            display: none;
        }
        
        /* Show dropdown when it has active class */
        .account-dropdown.active {
            display: block;
        }
    }
</style>

<!-- Desktop Navbar -->
<header class="desktop-navbar sticky top-0 z-50 flex items-center justify-between whitespace-nowrap border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur-xl shadow-sm" style="-webkit-backdrop-filter: blur(16px);">
    <div class="flex items-center">
        <?php $logo_variant = 'navbar'; include 'components/logo.php'; ?>
    </div>
    
    <!-- Desktop Navigation - Hidden on Mobile -->
    <nav class="hidden md:flex items-center gap-4">
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="index.php">Home</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="lyrics.php">Lyrics</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="news.php">News</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="chat.php">Chats</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="artist-chats.php">Artists</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="about.php">About</a>
        <a class="text-slate-700 hover:text-sky-600 text-sm font-medium leading-normal transition-colors" href="contact.php">Contact</a>
    </nav>
    
    <!-- Desktop Account Menu - Hidden on Mobile -->
    <div class="hidden md:flex items-center gap-3">
        <!-- Search Form -->
        <form action="lyrics.php" method="GET" class="relative flex items-center">
            <span class="material-icons absolute left-3 text-slate-500 text-base">search</span>
            <input name="search" class="form-input w-40 sm:w-64 rounded-md border-slate-300/80 bg-white/70 py-2 pl-10 pr-4 text-sm text-slate-700 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 placeholder-slate-500 backdrop-blur-sm" placeholder="Search lyrics..." type="search"/>
            <input type="hidden" name="field" value="title">
        </form>
        
        <!-- Login/Account Button -->
        <div class="relative account-menu">
            <?php if ($is_logged_in): ?>
                <button id="account-dropdown-toggle" class="flex items-center text-slate-700 hover:text-sky-600 transition-colors duration-300">
                    <span class="material-icons text-base">account_circle</span>
                    <span class="ml-1 text-sm font-medium">Account</span>
                </button>
                <div id="account-dropdown" class="account-dropdown">
                    <a href="profile.php" class="account-dropdown-item">Profile</a>
                    <?php if ($is_premium): ?>
                        <a href="subscription.php" class="account-dropdown-item">Subscription</a>
                    <?php else: ?>
                        <a href="subscription.php" class="account-dropdown-item">
                            <span class="flex items-center">
                                <span class="material-icons text-amber-500 mr-1 text-xs">star</span>
                                Upgrade to Premium
                            </span>
                        </a>
                    <?php endif; ?>
                    <a href="support.php" class="account-dropdown-item">Support</a>
                    <div class="account-dropdown-divider"></div>
                    <a href="logout.php" class="account-dropdown-item">Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="flex items-center text-slate-700 hover:text-sky-600 transition-colors duration-300 bg-white/80 border border-slate-200 rounded-md px-3 py-1.5 hover:bg-sky-50">
                    <span class="material-icons text-base mr-1">login</span>
                    <span class="text-sm font-medium">Login</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Mobile Bottom Navigation -->
<div class="mobile-navbar">
    <!-- Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav">
        <div class="mobile-nav-links">
            <a href="index.php" class="mobile-nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                <span class="material-icons">home</span>
                <span>Home</span>
            </a>
            <a href="lyrics.php" class="mobile-nav-link <?= basename($_SERVER['PHP_SELF']) === 'lyrics.php' ? 'active' : '' ?>">
                <span class="material-icons">music_note</span>
                <span>Lyrics</span>
            </a>
            <a href="artist-chats.php" class="mobile-nav-link <?= basename($_SERVER['PHP_SELF']) === 'artist-chats.php' ? 'active' : '' ?>">
                <span class="material-icons">people</span>
                <span>Artists</span>
            </a>
            <a href="chat.php" class="mobile-nav-link <?= basename($_SERVER['PHP_SELF']) === 'chat.php' ? 'active' : '' ?>">
                <span class="material-icons">chat</span>
                <span>Chats</span>
            </a>
            <?php if ($is_logged_in): ?>
                <div class="relative">
                    <a href="#" id="mobile-account-button" class="mobile-nav-link">
                        <span class="material-icons">account_circle</span>
                        <span>Account</span>
                    </a>
                    <div id="mobile-account-menu" class="hidden absolute bottom-full right-0 mb-2 w-48 bg-white rounded-md shadow-lg py-1 z-10 border border-gray-200">
                        <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            <span class="material-icons text-base mr-2">person</span> Profile
                        </a>
                        <?php if ($is_premium): ?>
                            <a href="subscription.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <span class="material-icons text-base mr-2 text-amber-500">star</span> Premium
                            </a>
                        <?php else: ?>
                            <a href="subscription.php" class="block px-4 py-2 text-sm text-amber-700 hover:bg-amber-50">
                                <span class="material-icons text-base mr-2">upgrade</span> Upgrade
                            </a>
                        <?php endif; ?>
                        <div class="border-t border-gray-100 my-1"></div>
                        <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            <span class="material-icons text-base mr-2">logout</span> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="mobile-nav-link">
                    <span class="material-icons">login</span>
                    <span>Login</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile account menu toggle
        const mobileAccountButton = document.getElementById('mobile-account-button');
        const mobileAccountMenu = document.getElementById('mobile-account-menu');
        const desktopAccountToggle = document.getElementById('account-dropdown-toggle');
        const desktopAccountMenu = document.getElementById('account-dropdown');

        // Mobile account menu functionality
        if (mobileAccountButton && mobileAccountMenu) {
            mobileAccountButton.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                mobileAccountMenu.classList.toggle('hidden');
                
                // Close if clicking outside
                const closeMenu = function(e) {
                    if (!mobileAccountButton.contains(e.target) && !mobileAccountMenu.contains(e.target)) {
                        mobileAccountMenu.classList.add('hidden');
                        document.removeEventListener('click', closeMenu);
                    }
                };
                
                // Add the event listener with a small delay to prevent immediate closure
                setTimeout(() => {
                    document.addEventListener('click', closeMenu);
                }, 10);
            });
        }

        // Desktop account menu functionality
        if (desktopAccountToggle && desktopAccountMenu) {
            desktopAccountToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const isExpanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', !isExpanded);
                desktopAccountMenu.style.display = isExpanded ? 'none' : 'block';
                
                // Close if clicking outside
                const closeDesktopMenu = function(e) {
                    if (!desktopAccountToggle.contains(e.target) && !desktopAccountMenu.contains(e.target)) {
                        desktopAccountMenu.style.display = 'none';
                        desktopAccountToggle.setAttribute('aria-expanded', 'false');
                        document.removeEventListener('click', closeDesktopMenu);
                    }
                };
                
                // Add the event listener with a small delay to prevent immediate closure
                setTimeout(() => {
                    document.addEventListener('click', closeDesktopMenu);
                }, 10);
            });
            
            // Prevent dropdown from closing when clicking inside it
            desktopAccountMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }

        // Close menus on window resize (if desktop size)
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 768) {
                if (mobileAccountMenu) mobileAccountMenu.classList.add('hidden');
                if (desktopAccountMenu) desktopAccountMenu.style.display = 'none';
                if (desktopAccountToggle) desktopAccountToggle.setAttribute('aria-expanded', 'false');
            }
        });
    });
</script>
