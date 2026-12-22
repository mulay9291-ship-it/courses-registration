
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";


// ========================================
// 1. INITIAL SETTINGS
// ========================================

$message = "";
$messageType = "success";


// Escape output
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars(
            (string)($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


// Create CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


// ========================================
// 2. READ SEARCH AND FILTER VALUES
// ========================================

$search = trim(
    $_GET['search'] ?? $_POST['search'] ?? ''
);

$department_id = filter_var(
    $_GET['department_id'] ?? $_POST['department_filter'] ?? '',
    FILTER_VALIDATE_INT
);

if (
    $department_id === false ||
    $department_id === null ||
    $department_id <= 0
) {
    $department_id = '';
}


// ========================================
// 3. HANDLE STUDENT DEPARTMENT UPDATE
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrf_token, $submittedToken)
    ) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'update_department') {

            $student_id = filter_var(
                $_POST['student_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $new_department_id = filter_var(
                $_POST['new_department_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                $student_id === false ||
                $student_id === null ||
                $student_id <= 0
            ) {

                $message = "Invalid student ID.";
                $messageType = "error";

            } elseif (
                $new_department_id === false ||
                $new_department_id === null ||
                $new_department_id <= 0
            ) {

                $message = "Please select a valid department.";
                $messageType = "error";

            } else {

                try {

                    // Check whether the department exists
                    $departmentCheck = $conn->prepare("
                        SELECT id
                        FROM departments
                        WHERE id = ?
                    ");

                    $departmentCheck->execute([
                        $new_department_id
                    ]);

                    if (!$departmentCheck->fetch()) {

                        $message = "Selected department does not exist.";
                        $messageType = "error";

                    } else {

                        // Update only student accounts
                        $updateStmt = $conn->prepare("
                            UPDATE users
                            SET department_id = ?
                            WHERE id = ?
                              AND role = 'student'
                        ");

                        $updateStmt->execute([
                            $new_department_id,
                            $student_id
                        ]);

                        if ($updateStmt->rowCount() > 0) {

                            $message = "Student department updated successfully.";

                        } else {

                            // Check if the student exists and whether
                            // the selected department was already assigned.
                            $studentCheck = $conn->prepare("
                                SELECT id, department_id
                                FROM users
                                WHERE id = ?
                                  AND role = 'student'
                            ");

                            $studentCheck->execute([$student_id]);

                            $studentExists = $studentCheck->fetch(
                                PDO::FETCH_ASSOC
                            );

                            if (!$studentExists) {

                                $message = "Student account not found.";
                                $messageType = "error";

                            } elseif (
                                (int)$studentExists['department_id'] ===
                                (int)$new_department_id
                            ) {

                                $message = "This department is already assigned.";

                            } else {

                                $message = "Department could not be updated.";
                                $messageType = "error";
                            }
                        }

                        // Refresh CSRF token after successful update
                        if ($messageType === "success") {

                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                            $csrf_token = $_SESSION['csrf_token'];
                        }
                    }

                } catch (PDOException $e) {

                    error_log($e->getMessage());

                    $message = "Unable to update the student department.";
                    $messageType = "error";
                }
            }

        } else {

            $message = "Invalid request.";
            $messageType = "error";

        }
    }
}


// ========================================
// 4. FETCH DEPARTMENTS
// ========================================

$departmentStmt = $conn->query("
    SELECT id, department_name
    FROM departments
    ORDER BY department_name ASC
");

$departments = $departmentStmt->fetchAll(PDO::FETCH_ASSOC);


// ========================================
// 5. FETCH STUDENTS
// ========================================

$sql = "
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.department_id,
        d.department_name,

        COUNT(r.id) AS total_registrations,

        SUM(
            CASE
                WHEN r.status = 'active' THEN 1
                ELSE 0
            END
        ) AS active_registrations,

        SUM(
            CASE
                WHEN r.status = 'cancelled' THEN 1
                ELSE 0
            END
        ) AS cancelled_registrations

    FROM users u

    LEFT JOIN departments d
        ON u.department_id = d.id

    LEFT JOIN registrations r
        ON u.id = r.user_id

    WHERE u.role = 'student'
";

$params = [];


// Search by student ID, name or email
if ($search !== '') {

    $sql .= "
        AND (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR CAST(u.id AS CHAR) LIKE ?
        )
    ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}


// Filter by department
if ($department_id !== '') {

    $sql .= " AND u.department_id = ? ";

    $params[] = $department_id;
}


// Group student information
$sql .= "
    GROUP BY
        u.id,
        u.full_name,
        u.email,
        u.department_id,
        d.department_name

    ORDER BY u.full_name ASC
";


$studentStmt = $conn->prepare($sql);

$studentStmt->execute($params);

$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);


// Number of students matching the filters
$totalStudents = count($students);


// ========================================
// 6. GENERAL STUDENT STATISTICS
// ========================================

$statsStmt = $conn->query("
    SELECT

        COUNT(*) AS total_students,

        SUM(
            CASE
                WHEN department_id IS NOT NULL THEN 1
                ELSE 0
            END
        ) AS assigned_students

    FROM users

    WHERE role = 'student'
");

$studentStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Students - CRMS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<main class="students-page">

    <h2>Student Management</h2>

    <p>
        View, search and manage student accounts.
    </p>


    <!-- =================================
         SUCCESS OR ERROR MESSAGE
    ================================== -->

    <?php if ($message !== ''): ?>

        <div class="student-message <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <!-- =================================
         STUDENT STATISTICS
    ================================== -->

    <section class="student-stats-grid">

        <div class="student-stat-card">

            <h3>Total Students</h3>

            <p>
                <?= (int)$studentStats['total_students'] ?>
            </p>

        </div>


        <div class="student-stat-card">

            <h3>Assigned to Department</h3>

            <p>
                <?= (int)$studentStats['assigned_students'] ?>
            </p>

        </div>


        <div class="student-stat-card">

            <h3>Students Found</h3>

            <p>
                <?= $totalStudents ?>
            </p>

        </div>

    </section>


    <!-- =================================
         SEARCH AND FILTER
    ================================== -->

    <section class="student-search-card">

        <h3>Search Students</h3>

        <form method="GET" class="student-search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by name, email or student ID"
                value="<?= e($search) ?>"
            >

            <select name="department_id">

                <option value="">
                    All Departments
                </option>

                <?php foreach ($departments as $department): ?>

                    <option
                        value="<?= (int)$department['id'] ?>"
                        <?= (string)$department_id ===
                            (string)$department['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($department['department_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">
                Search
            </button>

            <a href="manage_students.php">
                Clear
            </a>

        </form>

    </section>


    <!-- =================================
         STUDENT TABLE
    ================================== -->

    <section class="student-table-card">

        <h3>Registered Students</h3>

        <div class="student-table-wrapper">

            <table class="student-table">

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Student ID</th>

                        <th>Full Name</th>

                        <th>Email</th>

                        <th>Department</th>

                        <th>Total Registrations</th>

                        <th>Active</th>

                        <th>Cancelled</th>

                        <th>Manage Department</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($students)): ?>

                    <?php foreach ($students as $index => $student): ?>

                        <tr>

                            <td>
                                <?= $index + 1 ?>
                            </td>

                            <td>
                                <?= (int)$student['id'] ?>
                            </td>

                            <td>
                                <?= e($student['full_name']) ?>
                            </td>

                            <td>
                                <?= e($student['email']) ?>
                            </td>

                            <td>
                                <?= e(
                                    $student['department_name']
                                    ?? 'Not assigned'
                                ) ?>
                            </td>

                            <td>
                                <?= (int)$student['total_registrations'] ?>
                            </td>

                            <td>
                                <?= (int)$student['active_registrations'] ?>
                            </td>

                            <td>
                                <?= (int)$student['cancelled_registrations'] ?>
                            </td>

                            <td>

                                <form
                                    method="POST"
                                    class="student-department-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrf_token) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update_department"
                                    >

                                    <input
                                        type="hidden"
                                        name="student_id"
                                        value="<?= (int)$student['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="search"
                                        value="<?= e($search) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="department_filter"
                                        value="<?= e($department_id) ?>"
                                    >

                                    <select
                                        name="new_department_id"
                                        required
                                    >

                                        <option value="">
                                            Select Department
                                        </option>

                                        <?php foreach ($departments as $department): ?>

                                            <option
                                                value="<?= (int)$department['id'] ?>"
                                                <?= (string)$student['department_id'] ===
                                                    (string)$department['id']
                                                    ? 'selected'
                                                    : '' ?>
                                            >
                                                <?= e($department['department_name']) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button
                                        type="submit"
                                        <?= empty($departments) ? 'disabled' : '' ?>
                                    >
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="9" class="student-empty">

                            No students found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- =================================
         BACK TO DASHBOARD
    ================================== -->

    <div class="student-back-link">

        <a href="dashboard.php">
            Back to Admin Dashboard
        </a>

    </div>

</main>

</body>
</html>
