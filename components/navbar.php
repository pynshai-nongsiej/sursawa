<?php
// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];
?>

<nav class="bg-white shadow-md">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="index.php" class="flex items-center">
                    <img src="images/logo.png" alt="Sursawa Khasi Logo" class="h-10 mr-3" onerror="this.src='https://via.placeholder.com/40x40?text=SK'; this.onerror='';">
                    <span class="text-xl font-bold text-[#4EC9D3]">Sursawa Khasi</span>
                </a>
            </div>
            
            <!-- Navigation Links - Desktop -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="index.php" class="text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">Home</a>
                <a href="lyrics.php" class="text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">Lyrics</a>
                <a href="artist-chats.php" class="text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">Artists</a>
                <a href="chat.php" class="text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">Chat</a>
            </div>
            
            <!-- User Actions -->
            <div class="flex items-center space-x-4">
                <?php if ($is_logged_in): ?>
                    <?php if ($is_premium): ?>
                        <span class="premium-tag flex items-center">
                            <span class="material-icons mr-1" style="font-size: 12px;">star</span> Premium
                        </span>
                    <?php else: ?>
                        <a href="subscription.php" class="text-sm bg-gradient-to-r from-yellow-400 to-amber-500 hover:from-yellow-500 hover:to-amber-600 text-white px-4 py-1 rounded-full transition-all duration-300">
                            Upgrade
                        </a>
                    <?php endif; ?>
                    
                    <div class="relative group">
                        <button class="flex items-center text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">
                            <span class="material-icons">account_circle</span>
                            <span class="ml-1">Account</span>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-10 hidden group-hover:block">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <?php if ($is_premium): ?>
                                <a href="subscription.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Subscription</a>
                            <?php endif; ?>
                            <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="text-gray-700 hover:text-[#4EC9D3] transition-colors duration-300">Login</a>
                    <a href="register.php" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white px-4 py-2 rounded-md transition-colors duration-300">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
        <!-- Mobile Menu - No animations -->
    <div class="md:hidden flex items-center justify-between px-2 py-2 bg-white border-t border-gray-200 fixed bottom-0 left-0 right-0 z-50 shadow-lg">
        <a href="index.php" class="flex-1 flex flex-col items-center justify-center p-2" data-page="index">
            <span class="material-icons text-[#4EC9D3] text-2xl">home</span>
            <span class="text-xs mt-1 text-[#4EC9D3] font-medium">Home</span>
        </a>
        <a href="lyrics.php" class="flex-1 flex flex-col items-center justify-center p-2" data-page="lyrics">
            <span class="material-icons text-gray-600 text-2xl">lyrics</span>
            <span class="text-xs mt-1 text-gray-600">Lyrics</span>
        </a>
        <a href="artist-chats.php" class="flex-1 flex flex-col items-center justify-center p-2" data-page="artist-chats">
            <span class="material-icons text-gray-600 text-2xl">people</span>
            <span class="text-xs mt-1 text-gray-600">Artists</span>
        </a>
        <a href="chat.php" class="flex-1 flex flex-col items-center justify-center p-2" data-page="chat">
            <span class="material-icons text-gray-600 text-2xl">chat</span>
            <span class="text-xs mt-1 text-gray-600">Chat</span>
        </a>
            <?php if ($is_logged_in): ?>
                <div class="relative">
                    <button id="mobile-account-button" class="flex items-center text-gray-600">
                        <span class="material-icons">account_circle</span>
                    </button>
                    <div id="mobile-account-menu" class="hidden absolute bottom-full right-0 mb-2 w-48 bg-white rounded-md shadow-lg py-1 z-10">
                        <a href="profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <span class="material-icons text-base mr-2">person</span> Profile
                        </a>
                        <?php if ($is_premium): ?>
                            <a href="subscription.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <span class="material-icons text-base mr-2">star</span> Subscription
                            </a>
                        <?php else: ?>
                            <a href="subscription.php" class="flex items-center px-4 py-2 text-sm text-amber-700 hover:bg-amber-50">
                                <span class="material-icons text-base mr-2">upgrade</span> Upgrade to Premium
                            </a>
                        <?php endif; ?>
                        <div class="border-t border-gray-100 my-1"></div>
                        <a href="logout.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <span class="material-icons text-base mr-2">logout</span> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="flex-1 flex flex-col items-center justify-center p-2" data-page="login">
                    <span class="material-icons text-gray-600 text-2xl">login</span>
                    <span class="text-xs mt-1 text-gray-600">Login</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<style>
    /* Mobile nav item styles - No animations */
    a[data-page] {
        -webkit-tap-highlight-color: transparent;
        touch-action: manipulation;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }
    
    a[data-page] span {
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        -khtml-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }
    
    /* Account menu styles */
    #mobile-account-menu {
        display: none;
    }
    
    #mobile-account-menu.show {
        display: block;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Simple active state for current page
        const currentPage = window.location.pathname.split('/').pop() || 'index.php';
        document.querySelectorAll('a[data-page]').forEach(link => {
            const href = link.getAttribute('href');
            if (href && (currentPage.includes(href.replace('.php', '')) || 
                (currentPage === 'index.php' && href === 'index.php'))) {
                const icon = link.querySelector('.material-icons');
                const text = link.querySelector('span:not(.material-icons)');
                if (icon) icon.style.color = '#4EC9D3';
                if (text) {
                    text.style.color = '#4EC9D3';
                    text.style.fontWeight = '500';
                }
            }
        });

        // Simple account menu toggle
        const accountButton = document.getElementById('mobile-account-button');
        const accountMenu = document.getElementById('mobile-account-menu');
        if (accountButton && accountMenu) {
            accountButton.onclick = function(e) {
                e.preventDefault();
                accountMenu.style.display = accountMenu.style.display === 'block' ? 'none' : 'block';
            };
        }
    });
</script>
