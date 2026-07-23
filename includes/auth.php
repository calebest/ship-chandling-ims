<?php
// includes/auth.php
session_start();

// Redirect to login if user is not authenticated
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Restrict access to specific roles
function require_role($allowed_roles) {
    require_login();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // Log the unauthorized attempt
        global $pdo;
        if (isset($pdo)) {
            $user_id = $_SESSION['user_id'];
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, 'Unauthorized Access Attempt', 'Tried to access restricted page', $ip_address]);
        }
        
        // Redirect to dashboard with an error message
        $_SESSION['error'] = "You do not have permission to view that page.";
        header("Location: dashboard.php");
        exit();
    }
}
?>
