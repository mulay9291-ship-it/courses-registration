
<?php
require_once __DIR__ . "/../includes/security_headers.php";
require_once __DIR__ . "/../config/session.php";

// Start the session
if (session_status() === PHP_SESSION_NONE) {
   require_once __DIR__ . "/../config/session.php";
}

// Check whether the user is logged in and has the student role
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student'
) {
    header("Location: ../auth/login.php");
    exit;
}

// Only students can access student pages
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {

    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../auth/login.php");
    }

    exit;
}

// Generate CSRF token if it does not exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>
