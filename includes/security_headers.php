
<?php

// ========================================
// CRMS HTTP SECURITY HEADERS
// ========================================

if (!headers_sent()) {

    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');

    // Prevent unauthorized framing by other websites
    header('X-Frame-Options: SAMEORIGIN');

    // Control referrer information
    header('Referrer-Policy: strict-origin-when-cross-origin');

    // Disable unnecessary browser permissions
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // Prevent caching of authenticated pages
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    header('Pragma: no-cache');
}

?>
