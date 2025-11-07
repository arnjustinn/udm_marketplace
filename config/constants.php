<?php
/*
 * UDM Marketplace - Constants
 *
 * Defines site-wide constants for paths and other fixed values.
 */

// Define root URL
// This assumes the project is in a subfolder. 
// If it's at the root (e.g., http://localhost/), change this.
define('BASE_URL', 'https://25f83f62aad3.ngrok-free.app/udm_marketplace');

// Define project root path for file includes
// This gives the absolute path on the server (e.g., C:/xampp/htdocs/udm_marketplace)
define('PROJECT_ROOT', dirname(__DIR__));

// Define upload directory for item images
define('UPLOAD_PATH', PROJECT_ROOT . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');

// Site name
define('SITE_NAME', 'UDM Marketplace');

?>