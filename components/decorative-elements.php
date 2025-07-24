<?php
/**
 * Decorative Elements Component
 * 
 * This component adds animated decorative elements to pages
 * Include this file in any page that needs the decorative elements
 */

// Detect if we're on a page with a teal background or white background
// Pages with 'bg-[#4EC9D3]' or similar classes in the body tag are considered teal background
$isTealBackground = false;

// Check if the current file contains certain patterns that indicate a teal background
$currentFile = $_SERVER['PHP_SELF'];

// These pages are known to have teal backgrounds
$tealBackgroundPages = [
    '/index.php',
    '/about.php',
    '/admin.php',
    '/admin/index.php',
    '/admin/admin_dashboard.php'
];

// Check if current page is in the list of teal background pages
foreach ($tealBackgroundPages as $page) {
    if (strpos($currentFile, $page) !== false) {
        $isTealBackground = true;
        break;
    }
}

// Set the color scheme based on the background
$decorationClass = $isTealBackground ? 'on-teal-bg' : 'on-white-bg';
?>

<!-- Decorative elements -->
<div class="decoration decoration-top-right <?php echo $decorationClass; ?>"></div>
<div class="decoration decoration-bottom-left <?php echo $decorationClass; ?>"></div>
<div class="decoration decoration-center <?php echo $decorationClass; ?>"></div>

<!-- Floating particles -->
<div class="particles-container">
    <?php for ($i = 1; $i <= 15; $i++): ?>
        <div class="particle particle-<?php echo $i; ?> <?php echo $decorationClass; ?>"></div>
    <?php endfor; ?>
</div>

<!-- Animated shapes -->
<div class="animated-shapes">
    <div class="shape shape-circle <?php echo $decorationClass; ?>"></div>
    <div class="shape shape-square <?php echo $decorationClass; ?>"></div>
    <div class="shape shape-triangle <?php echo $decorationClass; ?>"></div>
    <div class="shape shape-plus <?php echo $decorationClass; ?>"></div>
    <div class="shape shape-squiggle <?php echo $decorationClass; ?>"></div>
</div>

<style>
    /* Decorative elements */
    .decoration {
        position: absolute;
        border-radius: 50%;
        z-index: -1;
        pointer-events: none;
    }
    
    /* Colors for teal background */
    .decoration.on-teal-bg {
        background: radial-gradient(circle, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.15) 70%, transparent 100%);
    }
    
    /* Colors for white background */
    .decoration.on-white-bg {
        background: radial-gradient(circle, rgba(78, 201, 211, 0.25) 0%, rgba(78, 201, 211, 0.15) 70%, transparent 100%);
    }
    
    .decoration-top-right {
        top: -150px;
        right: -150px;
        width: 400px;
        height: 400px;
        animation: float 15s ease-in-out infinite alternate;
    }
    
    .decoration-bottom-left {
        bottom: -150px;
        left: -150px;
        width: 350px;
        height: 350px;
        animation: float 20s ease-in-out infinite alternate-reverse;
    }
    
    .decoration-center {
        top: 50%;
        left: 50%;
        width: 500px;
        height: 500px;
        transform: translate(-50%, -50%);
        opacity: 0.05;
        animation: pulse 10s ease-in-out infinite;
    }
    
    /* Floating particles */
    .particles-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: -1;
        pointer-events: none;
    }
    
    .particle {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
    }
    
    /* Particles on teal background */
    .particle.on-teal-bg {
        background: rgba(255, 255, 255, 0.4);
    }
    
    /* Particles on white background */
    .particle.on-white-bg {
        background: rgba(78, 201, 211, 0.4);
    }
    
    <?php 
    // Generate random particles with different sizes, positions, and animations
    for ($i = 1; $i <= 15; $i++) {
        $size = rand(3, 12);
        $top = rand(0, 100);
        $left = rand(0, 100);
        $duration = rand(15, 40);
        $delay = rand(0, 10);
        echo ".particle-{$i} {\n";
        echo "    width: {$size}px;\n";
        echo "    height: {$size}px;\n";
        echo "    top: {$top}%;\n";
        echo "    left: {$left}%;\n";
        echo "    opacity: " . (rand(10, 40) / 100) . ";\n";
        echo "    animation: float-particle {$duration}s {$delay}s infinite linear alternate;\n";
        echo "}\n";
    }
    ?>
    
    /* Animated shapes */
    .animated-shapes {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: -1;
        pointer-events: none;
    }
    
    .shape {
        position: absolute;
        opacity: 0.3;
        pointer-events: none;
    }
    
    /* Circle shape */
    .shape-circle {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        top: 20%;
        left: 15%;
        animation: float-shape 25s infinite linear alternate;
    }
    
    .shape-circle.on-teal-bg {
        border: 3px solid rgba(255, 255, 255, 0.7);
    }
    
    .shape-circle.on-white-bg {
        border: 3px solid rgba(78, 201, 211, 0.7);
    }
    
    /* Square shape */
    .shape-square {
        width: 60px;
        height: 60px;
        top: 70%;
        left: 80%;
        animation: rotate-shape 30s infinite linear, float-shape 20s infinite ease-in-out alternate;
    }
    
    .shape-square.on-teal-bg {
        border: 3px solid rgba(255, 255, 255, 0.7);
    }
    
    .shape-square.on-white-bg {
        border: 3px solid rgba(78, 201, 211, 0.7);
    }
    
    /* Triangle shape */
    .shape-triangle {
        width: 0;
        height: 0;
        top: 30%;
        left: 75%;
        animation: rotate-shape 35s infinite linear reverse, float-shape 22s infinite ease-in-out alternate-reverse;
    }
    
    .shape-triangle.on-teal-bg {
        border-left: 40px solid transparent;
        border-right: 40px solid transparent;
        border-bottom: 70px solid rgba(255, 255, 255, 0.3);
    }
    
    .shape-triangle.on-white-bg {
        border-left: 40px solid transparent;
        border-right: 40px solid transparent;
        border-bottom: 70px solid rgba(78, 201, 211, 0.3);
    }
    
    /* Plus shape */
    .shape-plus {
        width: 60px;
        height: 60px;
        top: 80%;
        left: 30%;
        animation: rotate-shape 20s infinite linear, float-shape 18s infinite ease-in-out alternate;
        position: absolute;
    }
    
    .shape-plus:before,
    .shape-plus:after {
        content: '';
        position: absolute;
    }
    
    .shape-plus.on-teal-bg:before,
    .shape-plus.on-teal-bg:after {
        background-color: rgba(255, 255, 255, 0.5);
    }
    
    .shape-plus.on-white-bg:before,
    .shape-plus.on-white-bg:after {
        background-color: rgba(78, 201, 211, 0.5);
    }
    
    .shape-plus:before {
        width: 100%;
        height: 10px;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
    }
    
    .shape-plus:after {
        width: 10px;
        height: 100%;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
    }
    
    /* Squiggle shape */
    .shape-squiggle {
        width: 100px;
        height: 40px;
        top: 15%;
        left: 60%;
        border-radius: 50%;
        transform: rotate(-30deg);
        animation: squiggle 15s infinite ease-in-out alternate, float-shape 25s infinite ease-in-out alternate;
    }
    
    .shape-squiggle.on-teal-bg {
        background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0) 45%, rgba(255, 255, 255, 0.5) 50%, rgba(255, 255, 255, 0) 55%, transparent 100%);
    }
    
    .shape-squiggle.on-white-bg {
        background: linear-gradient(90deg, transparent 0%, rgba(78, 201, 211, 0) 45%, rgba(78, 201, 211, 0.5) 50%, rgba(78, 201, 211, 0) 55%, transparent 100%);
    }
    
    /* Animations */
    @keyframes float {
        0% { transform: translate(0, 0) rotate(0deg); }
        100% { transform: translate(30px, 30px) rotate(10deg); }
    }
    
    @keyframes pulse {
        0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.05; }
        50% { transform: translate(-50%, -50%) scale(1.1); opacity: 0.08; }
    }
    
    @keyframes float-particle {
        0% { transform: translate(0, 0); }
        25% { transform: translate(50px, -30px); }
        50% { transform: translate(100px, 20px); }
        75% { transform: translate(50px, 50px); }
        100% { transform: translate(0, 0); }
    }
    
    @keyframes float-shape {
        0% { transform: translate(0, 0); }
        25% { transform: translate(40px, -20px); }
        50% { transform: translate(80px, 40px); }
        75% { transform: translate(20px, 60px); }
        100% { transform: translate(0, 0); }
    }
    
    @keyframes rotate-shape {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    @keyframes squiggle {
        0%, 100% { opacity: 0.1; width: 100px; }
        50% { opacity: 0.2; width: 130px; }
    }
</style>
