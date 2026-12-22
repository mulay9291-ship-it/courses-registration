
<?php

// ========================================
// CRMS FLASH NOTIFICATION SYSTEM
// ========================================

// Set a notification for the next page
function crms_set_flash($type, $message): void
{
    $allowedTypes = [
        'success',
        'error',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    if (!is_string($message)) {
        return;
    }

    $_SESSION['crms_flash'] = [
        'type' => $type,
        'message' => $message
    ];
}


// Display and remove the notification
function crms_render_flash(): string
{
    if (
        !isset($_SESSION['crms_flash']) ||
        !is_array($_SESSION['crms_flash'])
    ) {
        return '';
    }

    $flash = $_SESSION['crms_flash'];

    // Remove it so it appears only once
    unset($_SESSION['crms_flash']);

    $type = $flash['type'] ?? 'info';
    $message = $flash['message'] ?? '';

    $allowedTypes = [
        'success',
        'error',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    if (!is_string($message)) {
        return '';
    }

    $safeMessage = htmlspecialchars(
        $message,
        ENT_QUOTES,
        'UTF-8'
    );

    $icons = [
        'success' => '✓',
        'error' => '✕',
        'warning' => '⚠',
        'info' => 'ℹ'
    ];

    return '
        <div class="crms-alert crms-alert-' . $type . '"
             role="alert">

            <span class="crms-alert-icon">
                ' . $icons[$type] . '
            </span>

            <span class="crms-alert-message">
                ' . $safeMessage . '
            </span>

        </div>
    ';
}

?>
