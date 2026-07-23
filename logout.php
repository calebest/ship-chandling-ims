<?php
// logout.php
require_once 'includes/config.php';
session_start();

if (isset($_SESSION['user_id'])) {
    log_action($pdo, $_SESSION['user_id'], 'Logout', 'User logged out.');
}

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>
