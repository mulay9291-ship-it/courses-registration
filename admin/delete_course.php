
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_courses.php");
    exit;
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header("Location: manage_courses.php?message=error");
    exit;
}

$course_id = filter_var(
    $_POST['course_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$course_id || $course_id <= 0) {
    header("Location: manage_courses.php?message=notfound");
    exit;
}

try {

    // Check whether the course has registration history
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM registrations WHERE course_id = ?"
    );

    $stmt->execute([$course_id]);

    $historyCount = (int)$stmt->fetchColumn();

    if ($historyCount > 0) {

        header("Location: manage_courses.php?message=hasregistrations");
        exit;

    }

    // Delete course
    $stmt = $conn->prepare(
        "DELETE FROM courses WHERE id = ?"
    );

    $stmt->execute([$course_id]);

    if ($stmt->rowCount() > 0) {

        header("Location: manage_courses.php?message=deleted");

    } else {

        header("Location: manage_courses.php?message=notfound");

    }

    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    header("Location: manage_courses.php?message=error");
    exit;

}

?>
