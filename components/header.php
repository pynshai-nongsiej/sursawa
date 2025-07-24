<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration if not already included
if (!isset($pdo)) {
    require_once __DIR__ . '/../db/config.php';
}

// Include session refresh to ensure subscription status is always up to date
require_once __DIR__ . '/session_refresh.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_premium = $is_logged_in && isset($_SESSION['user_premium']) && $_SESSION['user_premium'];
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
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&family=Spline+Sans%3Awght%40400%3B500%3B700&family=Poppins:wght@400;600;700&family=Montserrat:wght@300;400;500;600;700;800" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        /* Page transition animations */
        .page-transition {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #4EC9D3;
            z-index: 9999;
            transform: scaleY(0);
            transform-origin: top;
            transition: transform 0.6s cubic-bezier(0.86, 0, 0.07, 1);
            pointer-events: none;
        }

        .page-transition.active {
            transform: scaleY(1);
            transform-origin: bottom;
        }

        /* Custom styles */
        .glassmorphism {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 16px;
        }

        .glassmorphism-bg {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .song-card {
            transition: all 0.3s ease;
        }

        .song-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Mobile menu styles */
        .hamburger {
            position: relative;
            width: 24px;
            height: 20px;
            cursor: pointer;
            z-index: 1000;
        }

        .hamburger span {
            display: block;
            position: absolute;
            height: 2px;
            width: 100%;
            background: #1e293b;
            border-radius: 2px;
            opacity: 1;
            left: 0;
            transform: rotate(0deg);
            transition: .25s ease-in-out;
        }

        .hamburger span:nth-child(1) {
            top: 0;
        }

        .hamburger span:nth-child(2),
        .hamburger span:nth-child(3) {
            top: 9px;
        }

        .hamburger span:nth-child(4) {
            top: 18px;
        }

        .hamburger.open span:nth-child(1) {
            top: 9px;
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
            top: 9px;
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
