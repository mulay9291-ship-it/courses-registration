
<?php
require_once __DIR__ . "/../includes/security_headers.php";
require_once __DIR__ . "/../config/session.php";

if (session_status() === PHP_SESSION_NONE) {
   require_once __DIR__ . "/../config/session.php";
}

// Check login
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

// Check administrator role
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {

    header("Location: ../student/dashboard.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>
