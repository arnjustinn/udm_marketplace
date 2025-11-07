<?php
/*
 * UDM Marketplace - Admin Auth Middleware
 *
 * This file is included at the top of all pages in the /admin/ directory.
 * It ensures that only users with the 'admin' role can access them.
 */

// 1. Check if user is logged in (using session_check.php)
include_once(__DIR__ . '/session_check.php');

// 2. Check if user is an admin
if (!function_exists('isAdmin')) {
    // Include function definitions if not already
    include_once(__DIR__ . '/../config/functions.php');
}

if (!isAdmin()) {
    // User is logged in but NOT an admin
    $_SESSION['message_error'] = "Access Denied. You do not have permission to view that page.";
    
    // Redirect them to their user dashboard
    redirect('user/dashboard.php');
}

// If script reaches here, user is logged in AND is an admin.
?>