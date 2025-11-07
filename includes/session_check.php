<?php
/*
 * UDM Marketplace - Session Check
 *
 * This file is included at the top of pages that *require* a user to be logged in.
 * It checks for an active session and redirects to the login page if not found.
 */

// We must have started the session in config/database.php
// Manually include all config files, as this script runs before the main header.
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

if (!isLoggedIn()) {
    // Store a message to show on the login page
    $_SESSION['message_error'] = "You must be logged in to access that page.";
    
    // Redirect to login page
    redirect('login.php');
}

// Optional: Add a check for account verification
/*
if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    $_SESSION['message_error'] = "Please verify your account to access this feature.";
    redirect('user/profile.php');
}
*/
?>