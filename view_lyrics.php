<?php
// Include database configuration
require_once 'db/config.php';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

// Get the lyrics ID
$id = (int)$_GET['id'];

try {
    // Prepare and execute query with artist join
    $sql = "SELECT l.*, a.name as artist_name, a.image as artist_image 
            FROM lyrics l 
            LEFT JOIN artists a ON l.artist_id = a.id 
            WHERE l.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    
    // Fetch the lyrics with artist info
    $lyrics = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if lyrics exist
    if (!$lyrics) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    // Log error and redirect
    error_log("Error fetching lyrics: " . $e->getMessage());
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Script to hide debug buttons -->
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($lyrics['title']); ?> - Sursawa Khasi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Source+Serif+Pro:ital,wght@0,400;0,600;1,400&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        /* Base reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* HTML and Body setup */
        html {
            width: 100%;
            overflow-x: hidden;
        }

        body {
            width: 100%;
            min-height: 100vh;
            font-family: "Source Serif Pro", Georgia, serif;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9f8fb 100%);
            color: #333;
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Main content area */
        main {
            flex: 1;
            width: 100%;
            max-width: 100%;
            padding: 2rem 1rem;
            margin: 0 auto;
            position: relative;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Lyrics container */
        .lyrics-container {
            max-width: 800px;
            width: 100%;
            margin: 0 auto;
            padding: 0 0.5rem;
            position: relative;
        }
        
        @media (max-width: 640px) {
            .lyrics-container {
                padding: 0 0.25rem;
            }
        }

        /* Lyrics box */
        .lyrics-box {
            width: 100%;
            max-width: 100%;
            overflow: visible;
        }
        
        /* Prevent images and media from causing overflow */
        img, svg, video, iframe {
            max-width: 100%;
            height: auto;
        }
        
        /* Force word breaks for long text */
        .break-words, .lyrics-text p {
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }
        
        /* Lyrics styling */
        .lyrics-text p {
          margin-bottom: 0.8em;
          line-height: 1.8;
          white-space: pre-line;
          position: relative;
          padding-left: 0.5rem;
          font-family: "Source Serif Pro", Georgia, serif;
          font-size: 1.1rem;
          letter-spacing: 0.01em;
          transition: transform 0.3s ease, color 0.3s ease;
        }
        
        .lyrics-text p:hover {
          color: #000;
          transform: translateX(5px);
        }
        
        /* Verse/Chorus label styling */
        .lyrics-text p strong {
          display: block;
          font-weight: 700;
          color: #3fd0e3;
          margin-top: 1.5rem;
          margin-bottom: 0.5rem;
          font-size: 1.2rem;
          font-family: "Dancing Script", cursive;
          letter-spacing: 0.03em;
          position: relative;
          padding-left: 1.5rem;
        }
        
        .lyrics-text p strong::before {
          content: '♪';
          position: absolute;
          left: 0;
          top: 0;
          font-size: 1.2rem;
          color: #3fd0e3;
          opacity: 0.8;
          animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
          0%, 100% { transform: translateY(0); }
          50% { transform: translateY(-5px); }
        }
        
        /* Main lyrics container */
        .lyrics-box {
          background-color: rgba(255, 255, 255, 0.8);
          backdrop-filter: blur(10px);
          -webkit-backdrop-filter: blur(10px);
          box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05), 0 4px 10px rgba(0, 0, 0, 0.02);
          transition: all 0.3s ease-in-out;
          position: relative;
          overflow: hidden;
          border-radius: 1.5rem;
          max-width: 700px;
          margin: 0 auto;
          padding: 2.5rem;
          border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .lyrics-box:hover {
          box-shadow: 0 15px 30px rgba(63, 208, 227, 0.1), 0 5px 15px rgba(0, 0, 0, 0.05);
          transform: translateY(-5px);
        }
        
        /* Hide debug buttons */
        [id^="cascade-"], [class^="cascade-"], .cascade-buttons-container {
          display: none !important;
        }
        
        /* Gradient border effect */
        .lyrics-box::before {
          content: '';
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          height: 4px;
          background: linear-gradient(to right, #3fd0e3, #3f83e3);
          opacity: 1;
          animation: pulse 3s infinite;
        }
        
        @keyframes pulse {
          0%, 100% { opacity: 0.8; }
          50% { opacity: 1; }
        }
        
        /* Decorative elements */
        .lyrics-decoration {
          position: absolute;
          width: 300px;
          height: 300px;
          border-radius: 50%;
          background: radial-gradient(circle, rgba(63, 208, 227, 0.1) 0%, rgba(63, 131, 227, 0.05) 70%, transparent 100%);
          z-index: 0;
          pointer-events: none;
          animation: rotate 30s linear infinite;
        }
        
        @keyframes rotate {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
        
        .decoration-top-right {
          top: -150px;
          right: -150px;
        }
        
        .decoration-bottom-left {
          bottom: -150px;
          left: -150px;
        }
        
        /* Music note decorations */
        .music-note {
          position: fixed;
          font-size: 1.5rem;
          color: rgba(63, 208, 227, 0.3);
          z-index: -1;
          animation: float 6s ease-in-out infinite;
          pointer-events: none;
          transform: translateZ(0); /* Force hardware acceleration */
        }
        
        @keyframes float-note {
          0% { transform: translateY(0) rotate(0deg); opacity: 0; }
          10% { opacity: 1; }
          90% { opacity: 1; }
          100% { transform: translateY(-100px) rotate(20deg); opacity: 0; }
        }
        
        /* Song info styling */
        .song-info-badge {
          display: inline-flex;
          align-items: center;
          padding: 0.35rem 0.85rem;
          border-radius: 9999px;
          font-size: 0.875rem;
          font-weight: 500;
          background-color: rgba(63, 208, 227, 0.1);
          color: #3fd0e3;
          margin-right: 0.5rem;
          margin-bottom: 0.5rem;
          transition: all 0.3s ease;
          box-shadow: 0 2px 5px rgba(63, 208, 227, 0.1);
        }
        
        .song-info-badge:hover {
          background-color: rgba(63, 208, 227, 0.2);
          transform: translateY(-2px);
          box-shadow: 0 4px 8px rgba(63, 208, 227, 0.2);
        }
        
        /* Back button enhanced */
        .back-button {
          position: relative;
          overflow: hidden;
          transition: all 0.3s ease;
          box-shadow: 0 4px 10px rgba(63, 208, 227, 0.1);
        }
        
        .back-button::before {
          content: '';
          position: absolute;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: linear-gradient(45deg, rgba(63, 208, 227, 0.1), rgba(63, 131, 227, 0.1));
          opacity: 0;
          transition: opacity 0.3s ease;
        }
        
        .back-button:hover {
          transform: translateY(-3px);
          box-shadow: 0 6px 15px rgba(63, 208, 227, 0.2);
        }
        
        .back-button:hover::before {
          opacity: 1;
        }
        
        .back-button svg {
          transition: transform 0.3s ease;
        }
        
        .back-button:hover svg {
          transform: translateX(-3px);
        }
        
        /* Interactive highlight effect */
        .highlight-effect {
          position: absolute;
          width: 100px;
          height: 100px;
          border-radius: 50%;
          background: radial-gradient(circle, rgba(63, 208, 227, 0.2) 0%, rgba(63, 208, 227, 0) 70%);
          pointer-events: none;
          transform: translate(-50%, -50%);
          z-index: 0;
          opacity: 0;
          transition: opacity 0.5s ease;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col">
    <!-- Include decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Music note decorations -->
    <div class="music-note" style="top: 15%; left: 10%;">♪</div>
    <div class="music-note" style="top: 25%; left: 85%; animation-delay: 2s;">♫</div>
    <div class="music-note" style="top: 60%; left: 5%; animation-delay: 4s;">♩</div>
    <div class="music-note" style="top: 75%; left: 90%; animation-delay: 6s;">♬</div>
    <div class="music-note" style="top: 40%; left: 15%; animation-delay: 8s;">♪</div>
    
    <!-- Interactive highlight effect -->
    <div class="highlight-effect" id="highlight"></div>
    
    <main class="flex-1">
        <div class="lyrics-container">
                    <!-- Song header -->
                    <div class="mb-8 text-center">
                        <div class="flex justify-center mb-4">
                            <div class="scale-[0.4] origin-center">
                                <?php $logo_variant = 'white'; include 'components/logo.php'; ?>
                            </div>
                        </div>
                        <h1 class="text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl -mt-8" style="font-family: 'Playfair Display', serif;"><?php echo isset($lyrics['title']) ? htmlspecialchars($lyrics['title']) : 'Untitled'; ?></h1>
                        <?php if (!empty($lyrics['artist_name'])): ?>
                        <p class="mt-3 text-xl text-slate-600" style="font-family: 'Dancing Script', cursive; font-size: 1.5rem;"><?php echo htmlspecialchars($lyrics['artist_name']); ?></p>
                        <?php endif; ?>
                        
                        <!-- Song metadata badges -->
                        <div class="mt-4 flex flex-wrap justify-center">
                            <?php if (!empty($lyrics['album'])): ?>
                                <span class="song-info-badge">
                                    <svg class="inline-block w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 14.5c-2.49 0-4.5-2.01-4.5-4.5S9.51 7.5 12 7.5s4.5 2.01 4.5 4.5-2.01 4.5-4.5 4.5zm0-5.5c-.55 0-1 .45-1 1s.45 1 1 1 1-.45 1-1-.45-1-1-1z"/>
                                    </svg>
                                    <?php echo htmlspecialchars($lyrics['album']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($lyrics['language'])): ?>
                                <span class="song-info-badge">
                                    <svg class="inline-block w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12.87 15.07l-2.54-2.51.03-.03c1.74-1.94 2.98-4.17 3.71-6.53H17V4h-7V2H8v2H1v1.99h11.17C11.5 7.92 10.44 9.75 9 11.35 8.07 10.32 7.3 9.19 6.69 8h-2c.73 1.63 1.73 3.17 2.98 4.56l-5.09 5.02L4 19l5-5 3.11 3.11.76-2.04zM18.5 10h-2L12 22h2l1.12-3h4.75L21 22h2l-4.5-12zm-2.62 7l1.62-4.33L19.12 17h-3.24z"/>
                                    </svg>
                                    <?php echo htmlspecialchars($lyrics['language']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($lyrics['date_added'])): ?>
                            <span class="song-info-badge">
                                <svg class="inline-block w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
                                </svg>
                                <?php echo date('F j, Y', strtotime($lyrics['date_added'])); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Lyrics display -->
                    <div class="lyrics-box lyrics-text rounded-lg p-4 sm:p-6 md:p-8 relative">
                        <?php 
                        if (!empty($lyrics['content'])) {
                            // Process the lyrics to format sections like [Verse], [Chorus], etc.
                            $lyricsText = htmlspecialchars($lyrics['content']);
                            
                            // Replace section markers like [Verse], [Chorus] with styled elements
                            $lyricsText = preg_replace('/\[(.*?)\]/m', '<strong>[$1]</strong>', $lyricsText);
                            
                            // Convert newlines to paragraphs with proper styling
                            $paragraphs = explode("\n\n", $lyricsText);
                            $formattedLyrics = '';
                            
                            foreach ($paragraphs as $paragraph) {
                                $lines = array_filter(explode("\n", $paragraph));
                                if (!empty($lines)) {
                                    $formattedParagraph = implode("<br>", $lines);
                                    $formattedLyrics .= "<p class='text-lg leading-relaxed text-slate-700'>$formattedParagraph</p>\n";
                                }
                            }
                            
                            echo $formattedLyrics;
                        } else {
                            echo '<p class="text-lg text-slate-500 italic">No lyrics available for this song.</p>';
                        }
                        ?>
                    </div>
                    
                    <!-- Back button -->
                    <div class="mt-10 flex justify-center">
                        <a class="back-button flex items-center justify-center rounded-full bg-white px-6 py-3 text-base font-medium text-[#3fd0e3] shadow-md transition-colors hover:bg-[#3fd0e3] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#3fd0e3] focus:ring-offset-2" href="lyrics.php">
                            <svg class="mr-2" fill="currentColor" height="20" viewBox="0 0 256 256" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M224,128a8,8,0,0,1-8,8H59.31l58.35,58.34a8,8,0,0,1-11.32,11.32l-72-72a8,8,0,0,1,0-11.32l72-72a8,8,0,0,1,11.32,11.32L59.31,120H216A8,8,0,0,1,224,128Z"></path></svg>
                            Back to Lyrics
                        </a>
                    </div>
        </div>
    </main>
    
    <!-- Interactive elements script -->
    <script>
    // Mouse follow effect
    document.addEventListener('mousemove', function(e) {
        const highlight = document.getElementById('highlight');
        highlight.style.left = e.clientX + 'px';
        highlight.style.top = e.clientY + 'px';
        highlight.style.opacity = '1';
        
        // Hide the highlight after 2 seconds of no movement
        clearTimeout(window.highlightTimeout);
        window.highlightTimeout = setTimeout(function() {
            highlight.style.opacity = '0';
        }, 2000);
    });
    
    // Add animation to verse/chorus labels on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateX(0)';
            }
        });
    }, { threshold: 0.1 });
    
    // Observe all strong elements in lyrics
    document.addEventListener('DOMContentLoaded', function() {
        const strongElements = document.querySelectorAll('.lyrics-text p strong');
        strongElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateX(-20px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });
        
        // Create random floating music notes
        setInterval(createMusicNote, 3000);
    });
    
    // Function to create random floating music notes
    function createMusicNote() {
        const notes = ['♪', '♫', '♩', '♬'];
        const note = document.createElement('div');
        note.className = 'music-note';
        note.style.left = Math.random() * 80 + 10 + '%';
        note.style.top = '100%';
        note.style.animationDuration = (Math.random() * 5 + 5) + 's';
        note.textContent = notes[Math.floor(Math.random() * notes.length)];
        document.body.appendChild(note);
        
        // Remove note after animation completes
        setTimeout(() => {
            note.remove();
        }, 10000);
    }
    
    // Function to hide debug buttons
    function hideDebugButtons() {
      // Find and remove all debug-related elements
      const selectors = [
        '[id^="cascade-"]',
        '[class^="cascade-"]',
        '.cascade-buttons-container',
        'button[onclick*="sendElement"]',
        'button[onclick*="sendConsoleErrors"]',
        'div.cascade-buttons-container',
        'button.cascade-button'
      ];
      
      // Apply to all matching elements
      selectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(el => {
          if (el && el.parentNode) {
            el.parentNode.removeChild(el);
          }
        });
      });
    }

    // Run immediately and after a delay
    hideDebugButtons();
    setTimeout(hideDebugButtons, 100);
    setTimeout(hideDebugButtons, 500);
    setTimeout(hideDebugButtons, 1000);
    </script>
</body>
</html>
