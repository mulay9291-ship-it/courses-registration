
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/flash_messages.php";

// ========================================
// 1. INITIAL SETTINGS
// ========================================

$user_id = (int)$_SESSION['user_id'];

// Maximum credit hours allowed per semester
$MAX_CREDIT_HOURS = 21;


// ========================================
// 2. ACCEPT POST REQUESTS ONLY
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    crms_set_flash(
        'warning',
        'Please use the Register button to register for a course.'
    );

    header("Location: available_courses.php");
    exit;
}


// ========================================
// 3. VERIFY CSRF TOKEN
// ========================================

$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !is_string($submittedToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {

    crms_set_flash(
        'error',
        'Your request could not be verified. Please refresh the page and try again.'
    );

    header("Location: available_courses.php");
    exit;
}


// ========================================
// 4. VALIDATE COURSE ID
// ========================================

$course_id = filter_var(
    $_POST['course_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (
    $course_id === false ||
    $course_id === null ||
    $course_id <= 0
) {

    crms_set_flash(
        'error',
        'Invalid course selection.'
    );

    header("Location: available_courses.php");
    exit;
}


// ========================================
// 5. REGISTRATION PROCESS
// ========================================

try {

    // Start database transaction
    $conn->beginTransaction();


    // ========================================
    // 6. CHECK AND LOCK SELECTED COURSE
    // ========================================

    $stmt = $conn->prepare("
        SELECT
            id,
            capacity,
            semester_id,
            credit_hour
        FROM courses
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$course_id]);

    $course = $stmt->fetch(PDO::FETCH_ASSOC);


    // Check whether course exists
    if (!$course) {

        $conn->rollBack();

        crms_set_flash(
            'error',
            'The selected course could not be found.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 7. CHECK SEMESTER ASSIGNMENT
    // ========================================

    $semester_id = $course['semester_id'];

    if (
        $semester_id === null ||
        (int)$semester_id <= 0
    ) {

        $conn->rollBack();

        crms_set_flash(
            'warning',
            'This course has no assigned academic semester.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 8. CHECK AND LOCK SEMESTER STATUS
    // ========================================

    $semesterStmt = $conn->prepare("
        SELECT registration_status
        FROM semesters
        WHERE id = ?
        FOR UPDATE
    ");

    $semesterStmt->execute([$semester_id]);

    $semester = $semesterStmt->fetch(PDO::FETCH_ASSOC);


    // Reject missing or closed semesters
    if (
        !$semester ||
        $semester['registration_status'] !== 'open'
    ) {

        $conn->rollBack();

        crms_set_flash(
            'warning',
            'Registration for this academic semester is currently closed.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 9. CHECK DUPLICATE ACTIVE REGISTRATION
    // ========================================

    $activeCheck = $conn->prepare("
        SELECT id
        FROM registrations
        WHERE user_id = ?
          AND course_id = ?
          AND status = 'active'
        LIMIT 1
    ");

    $activeCheck->execute([
        $user_id,
        $course_id
    ]);

    $existingActive = $activeCheck->fetch(PDO::FETCH_ASSOC);

    if ($existingActive) {

        $conn->rollBack();

        crms_set_flash(
            'warning',
            'You are already registered for this course.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 10. CHECK MAXIMUM CREDIT HOURS
    // ========================================

    // Calculate current active credit hours
    // in the selected academic semester.

    $creditStmt = $conn->prepare("
        SELECT COALESCE(SUM(c.credit_hour), 0)

        FROM registrations r

        INNER JOIN courses c
            ON r.course_id = c.id

        WHERE r.user_id = ?
          AND r.status = 'active'
          AND c.semester_id = ?
    ");

    $creditStmt->execute([
        $user_id,
        $semester_id
    ]);

    $currentCreditHours = (float)$creditStmt->fetchColumn();


    // Get selected course credit hours
    $courseCreditHours = (float)$course['credit_hour'];


    // Validate course credit hours
    if ($courseCreditHours <= 0) {

        $conn->rollBack();

        crms_set_flash(
            'error',
            'The selected course has invalid credit-hour information.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // Calculate new total credit hours
    $newTotalCreditHours =
        $currentCreditHours + $courseCreditHours;


    // Check maximum credit-hour limit
    if ($newTotalCreditHours > $MAX_CREDIT_HOURS) {

        $conn->rollBack();

        crms_set_flash(
            'warning',
            'Registration rejected. You cannot exceed 21 credit hours per semester.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 11. COUNT ACTIVE COURSE REGISTRATIONS
    // ========================================

    $countStmt = $conn->prepare("
        SELECT COUNT(*)
        FROM registrations
        WHERE course_id = ?
          AND status = 'active'
    ");

    $countStmt->execute([$course_id]);

    $registered = (int)$countStmt->fetchColumn();


    // ========================================
    // 12. CHECK COURSE CAPACITY
    // ========================================

    $capacity = (int)$course['capacity'];

    if (
        $capacity <= 0 ||
        $registered >= $capacity
    ) {

        $conn->rollBack();

        crms_set_flash(
            'error',
            'Sorry, this course has reached its registration capacity.'
        );

        header("Location: available_courses.php");
        exit;
    }


    // ========================================
    // 13. CHECK PREVIOUS CANCELLED REGISTRATION
    // ========================================

    $cancelledCheck = $conn->prepare("
        SELECT id
        FROM registrations
        WHERE user_id = ?
          AND course_id = ?
          AND status = 'cancelled'
        ORDER BY id DESC
        LIMIT 1
    ");

    $cancelledCheck->execute([
        $user_id,
        $course_id
    ]);

    $previousRegistration = $cancelledCheck->fetch(
        PDO::FETCH_ASSOC
    );


    // ========================================
    // 14. REACTIVATE OR CREATE REGISTRATION
    // ========================================

    if ($previousRegistration) {

        // Reactivate previous cancelled registration

        $updateStmt = $conn->prepare("
            UPDATE registrations

            SET
                status = 'active',
                registration_date = CURRENT_TIMESTAMP

            WHERE id = ?
              AND user_id = ?
              AND course_id = ?
              AND status = 'cancelled'
        ");

        $updateStmt->execute([
            $previousRegistration['id'],
            $user_id,
            $course_id
        ]);

    } else {

        // Create new registration

        $insertStmt = $conn->prepare("
            INSERT INTO registrations
            (
                user_id,
                course_id,
                registration_date,
                status
            )

            VALUES (?, ?, CURRENT_TIMESTAMP, 'active')
        ");

        $insertStmt->execute([
            $user_id,
            $course_id
        ]);

    }


    // ========================================
    // 15. SAVE DATABASE TRANSACTION
    // ========================================

    $conn->commit();


    // ========================================
    // 16. SUCCESS NOTIFICATION
    // ========================================

    crms_set_flash(
        'success',
        'Your course registration was completed successfully.'
    );

    header("Location: my_courses.php");
    exit;


} catch (PDOException $e) {

    // Roll back transaction if an error occurs

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    // Record technical error in PHP error log
    error_log($e->getMessage());


    // Display a safe error message to the student

    crms_set_flash(
        'error',
        'Something went wrong while processing your registration. Please try again.'
    );

    header("Location: available_courses.php");
    exit;

}

?>

