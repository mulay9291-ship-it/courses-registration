
<?php

// ========================================
// CRMS SECURE SESSION CONFIGURATION
// ========================================

// Configure session security before starting the session

if (session_status() === PHP_SESSION_NONE) {

    // Prevent session ID adoption
    ini_set('session.use_strict_mode', '1');

    // Use cookies only for session IDs
    ini_set('session.use_only_cookies', '1');

    // Prevent JavaScript from reading session cookies
    ini_set('session.cookie_httponly', '1');

    // Prevent session IDs in URLs
    ini_set('session.use_trans_sid', '0');

    // Detect HTTPS
    $isHttps = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    // Configure session cookie
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Start session
    session_start();
}

?>
