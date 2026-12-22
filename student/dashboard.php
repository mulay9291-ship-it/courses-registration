
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";

$user_id = $_SESSION['user_id'];


// Maximum credit hours allowed per semester
$creditHourLimit = 21;

// Get the student's active credit hours for each semester
$creditSummaryStmt = $conn->prepare("
    SELECT
        s.id AS semester_id,
        s.academic_year,
        s.semester_name,
        s.registration_status,

        COUNT(r.id) AS registered_courses,

        COALESCE(
            SUM(
                CASE
                    WHEN r.id IS NOT NULL THEN c.credit_hour
                    ELSE 0
                END
            ),
            0
        ) AS total_credit_hours

    FROM semesters s

    LEFT JOIN courses c
        ON c.semester_id = s.id

    LEFT JOIN registrations r
        ON r.course_id = c.id
        AND r.user_id = ?
        AND r.status = 'active'

    GROUP BY
        s.id,
        s.academic_year,
        s.semester_name,
        s.registration_status,
        s.start_date

    HAVING
        COUNT(r.id) > 0
        OR s.registration_status = 'open'

    ORDER BY
        s.academic_year DESC,
        s.start_date DESC
");

$creditSummaryStmt->execute([$user_id]);

$creditSummaries = $creditSummaryStmt->fetchAll(
    PDO::FETCH_ASSOC
);

// Get student information
$sql = "SELECT u.full_name, u.email, d.department_name
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);

$student = $stmt->fetch();

if (!$student) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Count available courses
$totalCourses = $conn->query(
    "SELECT COUNT(*) FROM courses"
)->fetchColumn();

// Count active registrations belonging to this student
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM registrations
     WHERE user_id = ? AND status = 'active'"
);
$stmt->execute([$user_id]);

$registeredCourses = $stmt->fetchColumn();

// Get recent registered courses
$sql = "SELECT c.course_code, c.course_name,
               c.credit_hour, r.registration_date
        FROM registrations r
        JOIN courses c ON r.course_id = c.id
        WHERE r.user_id = ? AND r.status = 'active'
        ORDER BY r.registration_date DESC
        LIMIT 5";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);

$recentCourses = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">
            <h2>CRMS</h2>
            <p>University Portal</p>
        </div>

        <nav>

            <a href="dashboard.php" class="active">
                Dashboard
            </a>

            <a href="available_courses.php">
                Available Courses
            </a>

            <a href="my_courses.php">
                My Courses
            </a>

            <a href="profile.php">
                My Profile
            </a>
            <a href="registration_history.php">
            Registration History
          </a>

        </nav>

        <form action="../auth/logout.php" method="POST" class="logout-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <button type="submit" class="logout-button">
                Logout
            </button>

        </form>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <header class="top-header">

            <h2>Student Dashboard</h2>

            <div class="student-info">
                Welcome, <?= e($student['full_name']) ?>
            </div>

        </header>


        <!-- WELCOME SECTION -->

        <section class="welcome-section">

            <h1>Hello, <?= e($student['full_name']) ?>!</h1>

            <p>
                Welcome to the Course Registration Management System.
                Manage your university courses easily.
            </p>

            <p>
                Department:
                <strong>
                    <?= e($student['department_name'] ?? 'Not assigned') ?>
                </strong>
            </p>

        </section>

        
<section class="credit-summary-section">

    <h2>My Credit Hour Summary</h2>

    <p>
        Check your registered credit hours for each academic semester.
    </p>

    <?php if (!empty($creditSummaries)): ?>

        <div class="credit-summary-grid">

            <?php foreach ($creditSummaries as $summary): ?>

                <?php
                    $totalHours = (float)$summary['total_credit_hours'];

                    $percentage = (
                        $totalHours / $creditHourLimit
                    ) * 100;

                    // Keep the progress bar within 100%
                    $barWidth = min(100, max(0, $percentage));
                ?>

                <div class="credit-summary-card">

                    <h3>
                        <?= htmlspecialchars(
                            $summary['academic_year'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                        -
                        <?= htmlspecialchars(
                            $summary['semester_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <div class="credit-summary-details">

                        <span>Registered Courses</span>

                        <strong>
                            <?= (int)$summary['registered_courses'] ?>
                        </strong>

                    </div>

                    <div class="credit-summary-details">

                        <span>Total Credit Hours</span>

                        <strong>
                            <?= number_format($totalHours, 1) ?>
                            / <?= $creditHourLimit ?>
                        </strong>

                    </div>

                    <div class="credit-progress-track">

                        <div
                            class="credit-progress-fill"
                            style="width: <?= $barWidth ?>%;"
                        ></div>

                    </div>

                    <p class="credit-summary-note">
                        <?= number_format($percentage, 1) ?>% of
                        allowed credit hours used.
                    </p>

                    <?php if ($totalHours > $creditHourLimit): ?>

                        <p class="credit-limit-warning">
                            You have exceeded the credit-hour limit.
                        </p>

                    <?php elseif ($totalHours == $creditHourLimit): ?>

                        <p class="credit-limit-warning">
                            You have reached the maximum credit-hour limit.
                        </p>

                    <?php else: ?>

                        <p class="credit-summary-note">
                            Remaining credit hours:
                            <?= number_format(
                                $creditHourLimit - $totalHours,
                                1
                            ) ?>
                        </p>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="credit-summary-card">

            <p>
                No active semester or registered courses found.
            </p>

            <a href="available_courses.php">
                Browse Available Courses
            </a>

        </div>

    <?php endif; ?>

</section>

        <!-- STATISTICS -->

        <section class="statistics">

            <div class="stat-card">

                <h3>Available Courses</h3>

                <p><?= (int)$totalCourses ?></p>

            </div>


            <div class="stat-card">

                <h3>My Registered Courses</h3>

                <p><?= (int)$registeredCourses ?></p>

            </div>


            <div class="stat-card">

                <h3>My Department</h3>

                <p class="department-stat">
                    <?= e($student['department_name'] ?? 'Not assigned') ?>
                </p>

            </div>

        </section>


        <!-- RECENT COURSES -->

        <section class="content-card">

            <div class="section-heading">

                <h2>Recently Registered Courses</h2>

                <a href="my_courses.php">View All</a>

            </div>

            <?php if (count($recentCourses) > 0): ?>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Credit Hours</th>
                                <th>Registration Date</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($recentCourses as $course): ?>

                                <tr>

                                    <td><?= e($course['course_code']) ?></td>

                                    <td><?= e($course['course_name']) ?></td>

                                    <td><?= (int)$course['credit_hour'] ?></td>

                                    <td>
                                        <?= e($course['registration_date']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="empty-message">
                    You have not registered for any courses yet.
                </p>

                <a href="available_courses.php" class="primary-link">
                    Explore Available Courses
                </a>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
