
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

$message = "";
$error = "";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function assignEscape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Handle course assignment
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid form submission. Please try again.";

    } else {

        $course_id = filter_var(
            $_POST['course_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $semester_value = $_POST['semester_id'] ?? '';

        if (!$course_id) {

            $error = "Invalid course selected.";

        } else {

            // Check that the course exists
            $courseCheck = $conn->prepare(
                "SELECT id FROM courses WHERE id = ?"
            );

            $courseCheck->execute([$course_id]);

            if (!$courseCheck->fetch()) {

                $error = "Course not found.";

            } else {

                // Allow removing a course from its semester
                if ($semester_value === '') {

                    $semester_id = null;

                } else {

                    $semester_id = filter_var(
                        $semester_value,
                        FILTER_VALIDATE_INT
                    );

                }

                if (
                    $semester_value !== '' &&
                    !$semester_id
                ) {

                    $error = "Please select a valid semester.";

                } else {

                    // Verify the selected semester exists
                    if ($semester_id !== null) {

                        $semesterCheck = $conn->prepare(
                            "SELECT id FROM semesters WHERE id = ?"
                        );

                        $semesterCheck->execute([$semester_id]);

                        if (!$semesterCheck->fetch()) {
                            $error = "Selected semester does not exist.";
                        }
                    }

                    if ($error === "") {

                        $update = $conn->prepare(
                            "UPDATE courses
                             SET semester_id = ?
                             WHERE id = ?"
                        );

                        $update->execute([
                            $semester_id,
                            $course_id
                        ]);

                        header("Location: assign_courses.php?success=1");
                        exit;
                    }
                }
            }
        }
    }
}

// Display messages
if (isset($_GET['success'])) {
    $message = "Course semester assignment saved successfully.";
}

// Get all semesters
$semesterStmt = $conn->query("
    SELECT id, academic_year, semester_name,
           registration_status
    FROM semesters
    ORDER BY academic_year DESC, semester_name ASC
");

$semesters = $semesterStmt->fetchAll(PDO::FETCH_ASSOC);

// Get all courses and their assigned semesters
$sql = "
    SELECT
        c.id,
        c.course_code,
        c.course_name,
        c.credit_hour,
        d.department_name,
        c.semester_id,
        s.academic_year,
        s.semester_name
    FROM courses c
    LEFT JOIN departments d
        ON c.department_id = d.id
    LEFT JOIN semesters s
        ON c.semester_id = s.id
    ORDER BY c.course_code ASC
";

$courseStmt = $conn->query($sql);
$courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Assign Courses to Semesters</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #1e293b;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748b;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #0000000d;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
        }

        select {
            width: 100%;
            min-width: 230px;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .assigned {
            color: #166534;
            font-weight: bold;
        }

        .unassigned {
            color: #b45309;
            font-weight: bold;
        }

        .back {
            display: inline-block;
            margin-top: 22px;
            color: #2563eb;
            text-decoration: none;
        }

        .empty {
            padding: 25px;
            text-align: center;
            color: #64748b;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Assign Courses to Semesters</h1>

    <p class="subtitle">
        Select an academic semester for each course.
    </p>

    <?php if ($message !== ""): ?>

        <div class="success">
            <?= assignEscape($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= assignEscape($error) ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <h2>Course Assignment List</h2>

        <?php if (count($semesters) === 0): ?>

            <div class="empty">
                No semesters available.
                Please add a semester first.
                <br><br>
                <a href="manage_semesters.php">
                    Go to Manage Semesters
                </a>
            </div>

        <?php elseif (count($courses) === 0): ?>

            <div class="empty">
                No courses have been added yet.
            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Credit Hours</th>
                            <th>Assigned Semester</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($courses as $index => $course): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= assignEscape($course['course_code']) ?>
                            </td>

                            <td>
                                <?= assignEscape($course['course_name']) ?>
                            </td>

                            <td>
                                <?= assignEscape(
                                    $course['department_name'] ?? 'Not assigned'
                                ) ?>
                            </td>

                            <td>
                                <?= assignEscape($course['credit_hour']) ?>
                            </td>

                            <td>

                                <form
                                    method="POST"
                                    action="assign_courses.php"
                                    id="assignment-<?= (int)$course['id'] ?>"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= assignEscape($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="course_id"
                                        value="<?= (int)$course['id'] ?>"
                                    >

                                    <select name="semester_id">

                                        <option value="">
                                            Not assigned
                                        </option>

                                        <?php foreach ($semesters as $semester): ?>

                                            <option
                                                value="<?= (int)$semester['id'] ?>"
                                                <?= (int)$course['semester_id'] === (int)$semester['id']
                                                    ? 'selected'
                                                    : '' ?>
                                            >
                                                <?= assignEscape(
                                                    $semester['academic_year']
                                                    . ' - '
                                                    . $semester['semester_name']
                                                ) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </form>

                            </td>

                            <td>

                                <button
                                    type="submit"
                                    form="assignment-<?= (int)$course['id'] ?>"
                                >
                                    Save
                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

</div>

</body>
</html>
