<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $userId = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    
    // Log logout action
    log_activity($pdo, $userId, $role, 'Logout', 'User logged out successfully.');

    // Unset all session variables
    $_SESSION = [];

    // Destroy session cookie if set
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Destroy the session
    session_destroy();
}

// Redirect to login page
header("Location: login.php");
exit;
?>
