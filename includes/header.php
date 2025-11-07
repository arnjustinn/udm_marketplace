<?php
// This header is for the main user-facing pages
// We must include the config files first to get BASE_URL and session logic
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- The $page_title variable should be set on each page before including this header -->
    <title><?php echo isset($page_title) ? escape($page_title) . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <!-- Link to the main stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <!-- ADDED FONT AWESOME FOR ICONS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div id="wrapper">
        <?php include_once(PROJECT_ROOT . '/includes/navbar.php'); ?>
        <main id="main-content">
            <!-- Page content starts here -->