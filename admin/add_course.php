
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
)->fetchAll();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please try again.";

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

            $message = "Please enter valid course information.";

        } else {

            $check = $conn->prepare(
                "SELECT id FROM courses WHERE course_code = ?"
            );

            $check->execute([$code]);

            if ($check->fetch()) {

                $message = "This course code already exists.";

            } else {

                $deptCheck = $conn->prepare(
                    "SELECT id FROM departments WHERE id = ?"
                );

                $deptCheck->execute([$department_id]);

                if (!$deptCheck->fetch()) {

                    $message = "Please select a valid department.";

                } else {

                    $sql = "INSERT INTO courses
                            (course_code, course_name, department_id,
                             credit_hour, capacity, description)
                            VALUES (?, ?, ?, ?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    $stmt->execute([
                        $code,
                        $name,
                        $department_id,
                        $credit,
                        $capacity,
                        $description
                    ]);

                    header("Location: manage_courses.php?message=added");
                    exit;

                }
            }
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Course</title>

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
            <h2>Add New Course</h2>
            <a href="manage_courses.php">Back to Courses</a>
        </header>


        <section class="admin-content-card form-card">

            <h2>Course Information</h2>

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
                       placeholder="Example: IT301"
                       required>

                <label>Course Name</label>

                <input type="text"
                       name="course_name"
                       maxlength="150"
                       placeholder="Enter course name"
                       required>

                <label>Department</label>

                <select name="department_id" required>

                    <option value="">Select Department</option>

                    <?php foreach ($departments as $department): ?>

                        <option value="<?= (int)$department['id'] ?>">
                            <?= e($department['department_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label>Credit Hours</label>

                <input type="number"
                       name="credit_hour"
                       min="1"
                       max="10"
                       required>

                <label>Course Capacity</label>

                <input type="number"
                       name="capacity"
                       min="1"
                       placeholder="Example: 40"
                       required>

                <label>Description</label>

                <textarea name="description"
                          rows="4"
                          maxlength="1000"
                          placeholder="Enter course description"></textarea>

                <button type="submit" class="add-button">
                    Save Course
                </button>

            </form>

        </section>

    </main>

</div>

</body>
</html>
