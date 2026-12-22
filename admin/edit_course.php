
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$course_id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$course_id || $course_id <= 0) {
    header("Location: manage_courses.php?message=notfound");
    exit;
}

// Find course
$stmt = $conn->prepare(
    "SELECT * FROM courses WHERE id = ?"
);

$stmt->execute([$course_id]);

$course = $stmt->fetch();

if (!$course) {
    header("Location: manage_courses.php?message=notfound");
    exit;
}

// Get departments
$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
)->fetchAll();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request.";

    } else {

        $code = strtoupper(trim($_POST['course_code'] ?? ''));
        $name = trim($_POST['course_name'] ?? '');
        $department_id = filter_var(
            $_POST['department_id'] ?? '',
            FILTER_VALIDATE_INT
        );
        $credit = filter_var(
            $_POST['credit_hour'] ?? '',
            FILTER_VALIDATE_INT
        );
        $capacity = filter_var(
            $_POST['capacity'] ?? '',
            FILTER_VALIDATE_INT
        );
        $description = trim($_POST['description'] ?? '');

        if (
            $code === '' || strlen($code) > 30 ||
            $name === '' || strlen($name) > 150 ||
            !$department_id ||
            $credit === false || $credit < 1 || $credit > 10 ||
            $capacity === false || $capacity < 1 ||
            strlen($description) > 1000
        ) {

            $message = "Please enter valid information.";

        } else {

            // Ensure course code is unique
            $check = $conn->prepare(
                "SELECT id FROM courses
                 WHERE course_code = ? AND id != ?"
            );

            $check->execute([$code, $course_id]);

            if ($check->fetch()) {

                $message = "This course code is already in use.";

            } else {

                // Check department
                $dept = $conn->prepare(
                    "SELECT id FROM departments WHERE id = ?"
                );

                $dept->execute([$department_id]);

                if (!$dept->fetch()) {

                    $message = "Invalid department.";

                } else {

                    // Do not reduce capacity below active registrations
                    $count = $conn->prepare(
                        "SELECT COUNT(*) FROM registrations
                         WHERE course_id = ? AND status = 'active'"
                    );

                    $count->execute([$course_id]);

                    $activeCount = (int)$count->fetchColumn();

                    if ($capacity < $activeCount) {

                        $message = "Capacity cannot be less than the number of active registrations.";

                    } else {

                        $sql = "UPDATE courses SET
                                    course_code = ?,
                                    course_name = ?,
                                    department_id = ?,
                                    credit_hour = ?,
                                    capacity = ?,
                                    description = ?
                                WHERE id = ?";

                        $stmt = $conn->prepare($sql);

                        $stmt->execute([
                            $code,
                            $name,
                            $department_id,
                            $credit,
                            $capacity,
                            $description,
                            $course_id
                        ]);

                        header("Location: manage_courses.php?message=updated");
                        exit;

                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Course</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body>

<div class="admin-container">

    <aside class="admin-sidebar">

        <div class="admin-logo">
            <h2>CRMS</h2>
            <p>Administration Panel</p>
        </div>

        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="manage_courses.php" class="active">Manage Courses</a>
            <a href="view_students.php">View Students</a>
            <a href="manage_registrations.php">Manage Registrations</a>
        </nav>

        <form action="../auth/logout.php" method="POST"
              class="admin-logout">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">
            <button type="submit">Logout</button>
        </form>

    </aside>


    <main class="admin-main">

        <header class="admin-header">
            <h2>Edit Course</h2>
            <a href="manage_courses.php">Back to Courses</a>
        </header>

        <section class="admin-content-card form-card">

            <h2>Update Course Information</h2>

            <?php if ($message !== ''): ?>

                <div class="admin-notice">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">

                <label>Course Code</label>

                <input type="text"
                       name="course_code"
                       maxlength="30"
                       value="<?= e($course['course_code']) ?>"
                       required>

                <label>Course Name</label>

                <input type="text"
                       name="course_name"
                       maxlength="150"
                       value="<?= e($course['course_name']) ?>"
                       required>

                <label>Department</label>

                <select name="department_id" required>

                    <?php foreach ($departments as $department): ?>

                        <option
                            value="<?= (int)$department['id'] ?>"
                            <?= (int)$department['id'] ===
                                (int)$course['department_id']
                                ? 'selected' : '' ?>>

                            <?= e($department['department_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label>Credit Hours</label>

                <input type="number"
                       name="credit_hour"
                       min="1"
                       max="10"
                       value="<?= (int)$course['credit_hour'] ?>"
                       required>

                <label>Course Capacity</label>

                <input type="number"
                       name="capacity"
                       min="1"
                       value="<?= (int)$course['capacity'] ?>"
                       required>

                <label>Description</label>

                <textarea name="description"
                          rows="4"
                          maxlength="1000"><?= e($course['description'] ?? '') ?></textarea>

                <button type="submit" class="add-button">
                    Update Course
                </button>

            </form>

        </section>

    </main>

</div>

</body>
</html>
