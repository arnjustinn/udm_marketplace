<?php
/*
 * UDM Marketplace - Database Configuration
 *
 * This file establishes the connection to the MySQL database.
 * It's included by other files that need database access.
 */

// Database credentials
$servername = "localhost";
$username = "root";       // Default XAMPP username
$password = "";           // Default XAMPP password
$dbname = "udm_marketplace";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // If connection fails, stop the script and display the error
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Set character set to utf8mb4 for full_unicode support
$conn->set_charset("utf8mb4");

// Start the session
// We can start the session here as this file will be included almost everywhere.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>