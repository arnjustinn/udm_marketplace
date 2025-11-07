<?php
// Include minimal config to start session
include_once(__DIR__ . '/config/database.php');
include_once(__DIR__ . '/config/constants.php');
include_once(__DIR__ . '/config/functions.php');

// 1. Unset all session variables
$_SESSION = array();

// 2. Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destroy the session
session_destroy();

// 4. Redirect to login page with a success message
// We have to start a new session just to pass this one message
session_start();
$_SESSION['message_success'] = "You have been logged out successfully.";
redirect('login.php');

?>