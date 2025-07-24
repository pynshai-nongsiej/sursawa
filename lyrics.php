<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once 'db/config.php';

include 'components/header.php';


// Initialize search variables
$search = '';
$searchField = 'title';

// Process search query if submitted
$search = '';
$searchField = 'l.title'; // Default search field
$validFields = [
    'l.title' => 'l.title',
    'a.name' => 'a.name',
    'l.album' => 'l.album',
    'l.content' => 'l.content'
];

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    if (isset($_GET['field']) && isset($validFields[$_GET['field']])) {
        $searchField = $validFields[$_GET['field']];
    }
}

// Prepare SQL query based on search parameters
$sql = "SELECT l.*, a.name as artist_name 
        FROM lyrics l 
        LEFT JOIN artists a ON l.artist_id = a.id ";

if (!empty($search)) {
    $sql .= " WHERE $searchField LIKE :search ";
}

$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

// Get total lyrics count
$countSql = "SELECT COUNT(*) FROM lyrics";
$totalLyrics = $pdo->query($countSql)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Script to hide debug buttons -->
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0" name="viewport"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&family=Inter:wght@400;500;600;700&family=Roboto+Mono:wght@400;500" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <title>Sursawa Khasi - Song Lyrics</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link rel="stylesheet" href="components/navbar_styles.css">
    <style>
        /* Reset and base styles - FIXED */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        html {
            height: 100%;
            overflow-x: hidden;
            overflow-y: auto; /* FIXED: Ensure vertical scroll is enabled */
            -webkit-text-size-adjust: 100%;
        }
        
        body {
            min-height: 100vh;
            height: auto; /* FIXED: Changed from width-based to height-based */
            overflow-x: hidden;
            overflow-y: auto; /* FIXED: Ensure body can scroll vertically */
            position: relative;
            -webkit-overflow-scrolling: touch;
        }
        
        /* FIXED: Ensure content containers don't restrict height */
        .container, .container-fluid, .mx-auto, main {
            width: 100%;
            max-width: 100%;
            padding: 0 1rem;
            margin: 0 auto;
            /* Removed any height restrictions */
        }
        
        /* Prevent content overflow */
        img, svg, video, iframe {
            max-width: 100%;
            height: auto;
            display: block;
        }
        
        /* Page transition animations - FIXED positioning */
        .page-transition {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh; /* FIXED: Use vh instead of % */
            background-color: #4EC9D3;
            z-index: 9999;
            transform: translateY(100%);
            transition: transform 0.7s cubic-bezier(0.65, 0, 0.35, 1);
            pointer-events: none; /* FIXED: Prevent interference with scrolling */
        }
        
        .page-transition.active {
            transform: translateY(0);
            pointer-events: auto;
        }
        
        .page-transition.exit {
            transform: translateY(-100%);
        }
    </style>
    <style>
        body {
          font-family: 'Inter', sans-serif;
          background: #4EC9D3; /* Fallback solid color */
          position: relative;
          overflow-x: hidden;
          /* REMOVED: overflow-y restriction */
          -webkit-overflow-scrolling: touch;
        }
        
        /* Background pattern - FIXED positioning */
        body::after {
          content: '';
          position: fixed;
          top: 0;
          left: 0;
          right: 0;
          bottom: 0;
          background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 900'%3E%3Cdefs%3E%3ClinearGradient id='a' x1='0' x2='0' y1='1' y2='0' gradientTransform='rotate(0,0.5,0.5)'%3E%3Cstop offset='0' stop-color='%230FF'/%3E%3Cstop offset='1' stop-color='%23CF6'/%3E%3C/linearGradient%3E%3ClinearGradient id='b' x1='0' x2='0' y1='0' y2='1' gradientTransform='rotate(0,0.5,0.5)'%3E%3Cstop offset='0' stop-color='%23F00'/%3E%3Cstop offset='1' stop-color='%23FC0'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cg fill='%23FFF' fill-opacity='0' stroke-miterlimit='10'%3E%3Cg stroke='url(%23a)' stroke-width='3.3'%3E%3Cpath transform='translate(-10.5 1.2) rotate(-1.8 1409 581) scale(0.918)' d='M1409 581 1450.35 511 1490 581z'/%3E%3Ccircle stroke-width='1.1' transform='translate(-12 24) rotate(-2.4 800 450) scale(1.027)' cx='500' cy='100' r='40'/%3E%3Cpath transform='translate(18 -30) rotate(-42 401 736) scale(1.027)' d='M400.86 735.5h-83.73c0-23.12 18.74-41.87 41.87-41.87S400.86 712.38 400.86 735.5z'/%3E%3C/g%3E%3Cg stroke='url(%23b)' stroke-width='1'%3E%3Cpath transform='translate(72 -4.8) rotate(-1.2 150 345) scale(0.81)' d='M149.8 345.2 118.4 389.8 149.8 434.4 181.2 389.8z'/%3E%3Crect stroke-width='2.2' transform='translate(-48 -36) rotate(-7.2 1089 759)' x='1039' y='709' width='100' height='100'/%3E%3Cpath transform='translate(-90 36) rotate(-12 1400 100) scale(0.7)' d='M1426.8 100c-17.5 0-31.7 14.2-31.7 31.7s14.2 31.7 31.7 31.7 31.7-14.2 31.7-31.7S1444.3 100 1426.8 100z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
          background-size: cover;
          background-position: center;
          background-attachment: fixed; /* FIXED: Proper background attachment */
          z-index: -1;
          pointer-events: none;
        }
        
        /* Main content wrapper */
        .content-wrapper {
          position: relative;
          z-index: 1;
          min-height: 100vh;
          width: 100%;
          display: flex;
          flex-direction: column;
          padding-bottom: 4rem; /* Add space for mobile nav */
        }
        
        /* Ensure main content takes available space */
        main {
          flex: 1 0 auto;
          width: 100%;
        }
        
        .hover-text-sky-600:hover {
          color: #0284c7;
        }
        .hover-bg-slate-50:hover {
          background-color: #f8fafc;
        }
        .glassmorphism-bg {
          background: rgba(255, 255, 255, 0.1);
          backdrop-filter: blur(10px);
          -webkit-backdrop-filter: blur(10px);
          border: 1px solid rgba(255, 255, 255, 0.18);
          box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        }
        .song-card {
          transition: transform 0.3s ease, box-shadow 0.3s ease;
          perspective: 1000px;
        }
        .song-card:hover {
          transform: translateY(-5px) translateZ(20px) rotateX(2deg) rotateY(-1deg);
          box-shadow: 0 12px 40px 0 rgba(0, 0, 0, 0.2), 0 2px 10px 0 rgba(0, 0, 0, 0.1);
        }
        @keyframes subtle-parallax {
          from {
            background-position: 50% 50%;
          }
          to {
            background-position: 50% 52%;
          }
        }
        .parallax-bg {
          /* Disable parallax on mobile devices */
          animation: none;
        }
        
        @media (min-width: 768px) {
          .parallax-bg {
            animation: subtle-parallax 60s infinite alternate linear;
          }
        }
        
        /* Hide debug buttons */
        [id^="cascade-"], [class^="cascade-"], .cascade-buttons-container {
          display: none !important;
        }
        
        /* Mobile-specific styles */
        @media screen and (max-width: 768px) {
            html, body {
                height: 100%;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            body {
                position: relative;
                overflow-x: hidden;
            }
            
            /* Ensure content isn't hidden behind the fixed nav */
            .content-wrapper {
                padding-bottom: 72px; /* Space for mobile nav */
            }
        }
    </style>
</head>
<body class="text-slate-800">
<!-- Page transition element -->
<div class="page-transition"></div>

<!-- Include decorative elements -->
<?php include 'components/decorative-elements.php'; ?>

<div class="content-wrapper">
    <div class="w-full">
        <main class="w-full py-8 px-4 sm:px-6">
            <div class="w-full max-w-6xl mx-auto glassmorphism-bg rounded-xl p-4 sm:p-6 md:p-8 lg:p-10 shadow-2xl overflow-hidden">
                <div class="flex flex-col sm:flex-row justify-between items-center mb-6 sm:mb-8 gap-4">
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-semibold text-slate-900 text-center sm:text-left">Discover Song Lyrics</h2>
                    <span class="bg-sky-600/80 text-white text-sm font-medium py-1.5 px-3 rounded-full whitespace-nowrap">Total Songs: <?php echo $totalLyrics; ?></span>
                </div>
                
                <!-- Search Form -->
                <div class="mb-8 bg-white/50 backdrop-blur-sm border border-white/30 rounded-lg p-4 sm:p-6 shadow-lg">
                    <form action="" method="GET" class="space-y-4 md:space-y-0 md:grid md:grid-cols-12 md:gap-4">
                        <div class="md:col-span-7 lg:col-span-6">
                            <input type="text" name="search" class="w-full rounded-md border-slate-300/80 bg-white/70 py-2 px-4 text-sm text-slate-700 focus:border-sky-500 focus:ring-1 focus:ring-sky-500" placeholder="Search for lyrics..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="md:col-span-5 lg:col-span-4">
                            <select name="field" class="w-full rounded-md border-slate-300/80 bg-white/70 py-2 px-4 text-sm text-slate-700 focus:border-sky-500 focus:ring-1 focus:ring-sky-500">
                                <option value="l.title" <?php echo $searchField === 'l.title' ? 'selected' : ''; ?>>Title</option>
                                <option value="a.name" <?php echo $searchField === 'a.name' ? 'selected' : ''; ?>>Artist</option>
                                <option value="l.album" <?php echo $searchField === 'l.album' ? 'selected' : ''; ?>>Album</option>
                                <option value="l.content" <?php echo $searchField === 'l.content' ? 'selected' : ''; ?>>Lyrics Content</option>
                            </select>
                        </div>
                        <div class="md:col-span-12 lg:col-span-2">
                            <button type="submit" class="w-full bg-sky-600/80 text-white font-medium py-2 px-4 rounded-md hover:bg-sky-700/90 transition-all duration-200 ease-in-out flex items-center justify-center">
                                <span class="material-icons mr-1 text-sm">search</span> Search
                            </button>
                        </div>
                    </form>
                </div>
                <?php if (!empty($search)): ?>
                    <div class="mb-6 bg-sky-100/80 text-sky-800 px-4 py-3 rounded-lg flex items-center justify-between">
                        <div>
                            <span class="material-icons text-sky-600 align-middle mr-2 text-base">info</span>
                            Search results for: <strong><?php echo htmlspecialchars($search); ?></strong> in <strong><?php echo htmlspecialchars($searchField); ?></strong>
                        </div>
                        <a href="lyrics.php" class="text-sky-700 hover:text-sky-900 font-medium text-sm">Clear search</a>
                    </div>
                <?php endif; ?>
                
                <!-- Lyrics Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 md:gap-8">
                    <?php if ($stmt->rowCount() > 0): ?>
                        <?php while ($row = $stmt->fetch()): ?>
                            <div class="song-card bg-white/50 backdrop-blur-sm border border-white/30 rounded-lg p-4 sm:p-5 md:p-6 shadow-lg hover:shadow-xl">
                                <h3 class="text-lg font-medium text-slate-800 mb-1"><?php echo !empty($row['title']) ? htmlspecialchars($row['title']) : 'Untitled'; ?></h3>
                                <p class="text-sm text-slate-600 mb-2"><?php echo !empty($row['artist_name']) ? htmlspecialchars($row['artist_name']) : 'Unknown Artist'; ?></p>
                                
                                <!-- Song metadata badges -->
                                <div class="flex flex-wrap gap-2 mb-4">
                                    <?php if (!empty($row['album'])): ?>
                                    <span class="inline-flex items-center rounded-full bg-blue-100/70 px-2 py-1 text-xs font-medium text-blue-700">
                                        <span class="material-icons text-xs mr-1">album</span>
                                        <?php echo htmlspecialchars($row['album']); ?>
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($row['language'])): ?>
                                    <span class="inline-flex items-center rounded-full bg-purple-100/70 px-2 py-1 text-xs font-medium text-purple-700">
                                        <span class="material-icons text-xs mr-1">translate</span>
                                        <?php echo htmlspecialchars($row['language']); ?>
                                    </span>
                                    <?php endif; ?>
                                    
                                    <span class="inline-flex items-center rounded-full bg-green-100/70 px-2 py-1 text-xs font-medium text-green-700">
                                        <span class="material-icons text-xs mr-1">calendar_today</span>
                                        <span class="text-slate-600 text-sm"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
                                    </span>
                                </div>
                                
                                <a class="group inline-flex items-center text-sm font-medium text-sky-700 hover:text-sky-800 transition-colors" href="view_lyrics.php?id=<?php echo $row['id']; ?>">
                                    <span>View Lyrics</span>
                                    <span class="material-icons ml-1.5 text-lg transform transition-transform duration-150 group-hover:translate-x-0.5">arrow_forward</span>
                                </a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-span-full text-center py-12">
                            <div class="text-slate-500 mb-4">
                                <span class="material-icons text-5xl">search_off</span>
                            </div>
                            <h3 class="text-xl font-medium text-slate-700 mb-2">No lyrics found</h3>
                            <p class="text-slate-500">Try adjusting your search criteria</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($stmt->rowCount() > 9): ?>
                <div class="mt-16 text-center">
                    <button class="bg-sky-600/80 text-white font-medium py-3 px-8 rounded-lg hover:bg-sky-700/90 transition-all duration-200 ease-in-out text-sm shadow-md hover:shadow-lg transform hover:scale-105">
                        Load More Songs
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </main>

        <?php include 'components/footer.php'; ?>
    </div>
</div>

<!-- Page transition script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const pageTransition = document.querySelector('.page-transition');
        
        // Only run this code if the transition element exists
        if (pageTransition) {
            // Function to handle navigation
            function handleNavigation(e) {
                const href = this.getAttribute('href');
                // Skip if already handled or if it's a hash link
                if (this.dataset.navigationHandled || href.startsWith('#')) {
                    return;
                }
                
                // Don't prevent default for external links, mailto: links, or anchor links
                if (href.includes('://') || href.startsWith('mailto:') || href.startsWith('#')) {
                    return;
                }
                
                e.preventDefault();
                
                // If the link is already being handled, don't do anything
                if (this.dataset.navigationHandled === 'true') {
                    return;
                }
                
                // Mark as handled to prevent multiple triggers
                this.dataset.navigationHandled = 'true';
                
                // Activate transition
                pageTransition.classList.add('active');
                
                // After transition completes, navigate to the page
                setTimeout(() => {
                    window.location.href = href;
                }, 700);
            }
            
            // Add click event listeners to all internal links
            function setupLinks() {
                const links = document.querySelectorAll('a[href]:not([href^="#"]):not([href^="javascript"]):not([href*="://"])');
                links.forEach(link => {
                    if (!link.dataset.navigationHandled) {
                        link.dataset.navigationHandled = 'false';
                        link.addEventListener('click', handleNavigation);
                    }
                });
            }
            
            // Initial setup
            setupLinks();
            
            // Also handle any dynamically added links
            const observer = new MutationObserver((mutations) => {
                let needsSetup = false;
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length) {
                        needsSetup = true;
                    }
                });
                if (needsSetup) {
                    setupLinks();
                }
            });
            
            // Start observing the document with the configured parameters
            observer.observe(document.body, { 
                childList: true, 
                subtree: true 
            });
        }
    });
</script>
</body>
</html>