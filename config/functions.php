<?php
/*
 * UDM Marketplace - Helper Functions
 *
 * Contains reusable functions for the application.
 */

// Ensure config files are loaded
// This file is usually loaded after database.php and constants.php

/**
 * Redirects to a specified URL.
 *
 * @param string $url The URL to redirect to (can be relative to BASE_URL or absolute).
 */
function redirect($url) {
    if (strpos($url, 'http') !== 0) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header("Location: $url");
    exit();
}

/**
 * Checks if a user is logged in.
 *
 * @return bool True if user is logged in, false otherwise.
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Checks if the logged-in user is an admin.
 *
 * @return bool True if user is an admin, false otherwise.
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

/**
 * Escapes output to prevent XSS.
 *
 * @param string $string The string to escape.
 * @return string The escaped string.
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Displays a formatted price.
 *
 * @param float $price The price to format.
 * @return string The formatted price string (e.g., "₱1,234.50").
 */
function formatPrice($price) {
    return '₱' . number_format($price, 2);
}

/**
 * Shows a session-based message (e.g., "Item posted successfully").
 * This is a simple "flash message" system.
 *
 * @param string $name The name of the session message (e.g., 'success', 'error').
 */
function showMessage($name) {
    if (isset($_SESSION[$name])) {
        $message = $_SESSION[$name];
        unset($_SESSION[$name]);
        
        $class = (strpos($name, 'error') !== false) ? 'message-error' : 'message-success';
        
        echo "<div class='message $class'>" . escape($message) . "</div>";
    }
}
?>