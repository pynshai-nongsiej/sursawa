<?php
/**
 * SURSAWA Logo Component
 * 
 * This component provides three logo variants:
 * 1. Teal background with white text/elements (logo-teal-bg.php)
 * 2. White background with teal text/elements (logo-white-bg.php)
 * 3. Compact navbar version with teal text/elements (logo-navbar.php)
 *
 * Usage:
 * <?php $logo_variant = 'teal'; include 'components/logo.php'; ?> - Uses teal background variant
 * <?php $logo_variant = 'white'; include 'components/logo.php'; ?> - Uses white background variant
 * <?php $logo_variant = 'navbar'; include 'components/logo.php'; ?> - Uses compact navbar variant
 * <?php include 'components/logo.php'; ?> - Uses the default variant (white bg)
 */

// Determine which variant to use
$variant = isset($logo_variant) ? $logo_variant : 'white';

if ($variant === 'teal') {
    include __DIR__ . '/logo-teal-bg.php';
} elseif ($variant === 'navbar') {
    include __DIR__ . '/logo-navbar.php';
} else {
    include __DIR__ . '/logo-white-bg.php';
}

// Reset the variant variable to avoid affecting other includes
unset($logo_variant);
?>
