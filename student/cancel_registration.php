
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_courses.php");
    exit;
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header("Location: my_courses.php?message=invalid");
    exit;
}

// Validate registration ID
$registration_id = filter_var(
    $_POST['registration_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$registration_id || $registration_id <= 0) {
    header("Location: my_courses.php?message=invalid");
    exit;
}

try {

    // Cancel only the current student's active registration
    $sql = "UPDATE registrations
            SET status = 'cancelled'
            WHERE id = ?
            AND user_id = ?
            AND status = 'active'";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $registration_id,
        $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() > 0) {

        header("Location: my_courses.php?message=cancelled");

    } else {

        header("Location: my_courses.php?message=notfound");

    }

    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    header("Location: my_courses.php?message=error");
    exit;

}

?>
