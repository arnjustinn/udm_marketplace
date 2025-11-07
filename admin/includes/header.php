<?php
// This header is for the ADMIN pages
// auth_middleware.php should have already been included,
// which in turn includes database.php, constants.php, etc.

// If config files aren't loaded, load them
if (!defined('PROJECT_ROOT')) {
    include_once(__DIR__ . '/../../config/database.php');
    include_once(__DIR__ . '/../../config/constants.php');
    include_once(__DIR__ . '/../../config/functions.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- The $page_title variable is set on each admin page -->
    <title><?php echo isset($page_title) ? escape($page_title) : 'Admin Panel'; ?> - <?php echo SITE_NAME; ?></title>
    <!-- Link to the main stylesheet (we can add an admin-specific one too) -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin_style.css"> <!-- Admin-specific styles -->
    <!-- ADDED FONT AWESOME FOR ICONS (in case main header isn't loaded) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body class="admin-body">
    <div id="admin-wrapper">
        <!-- ADDED: Backdrop for mobile sidebar -->
        <div id="admin-sidebar-backdrop"></div>
        
        <?php include_once(PROJECT_ROOT . '/admin/includes/sidebar.php'); ?>
        
        <div id="admin-main-content">
            <?php include_once(PROJECT_ROOT . '/admin/includes/topbar.php'); ?>
            
            <div id="admin-page-content">
                <!-- Admin page content starts here -->