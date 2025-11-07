<?php
/*
 * UDM Marketplace - Root Index
 *
 * This file acts as the main entry point.
 * It redirects users to the most appropriate page.
 */

// We need config files for session logic and redirects
include_once(__DIR__ . '/config/database.php');
include_once(__DIR__ . '/config/constants.php');
include_once(__DIR__ . '/config/functions.php');

if (isLoggedIn()) {
    // If logged in, go to the main browsing page
    redirect('marketplace/browse.php');
} else {
    // If not logged in, go to the login page
    redirect('login.php');
}

// Fallback in case redirect fails
exit();
?>