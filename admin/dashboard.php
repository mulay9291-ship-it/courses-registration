
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

// ========================================
// ADMIN DASHBOARD STATISTICS
// ========================================

$adminStatsStmt = $conn->query("
    SELECT

        (SELECT COUNT(*)
         FROM users
         WHERE role = 'student') AS total_students,

        (SELECT COUNT(*)
         FROM courses) AS total_courses,

        (SELECT COUNT(*)
         FROM registrations) AS total_registrations,

        (SELECT COUNT(*)
         FROM registrations
         WHERE status = 'active') AS active_registrations,

        (SELECT COUNT(*)
         FROM registrations
         WHERE status = 'cancelled') AS cancelled_registrations,

        (SELECT COUNT(*)
         FROM departments) AS total_departments,

        (SELECT COUNT(*)
         FROM semesters
         WHERE registration_status = 'open') AS open_semesters
");

$adminStats = $adminStatsStmt->fetch(PDO::FETCH_ASSOC);


// ========================================
// REGISTRATION STATISTICS BY SEMESTER
// ========================================

$semesterStatsStmt = $conn->query("
    SELECT
        s.id,
        s.academic_year,
        s.semester_name,

        COUNT(DISTINCT CASE
            WHEN r.status = 'active' THEN r.id
        END) AS active_registrations

    FROM semesters s

    LEFT JOIN courses c
        ON c.semester_id = s.id

    LEFT JOIN registrations r
        ON r.course_id = c.id

    GROUP BY
        s.id,
        s.academic_year,
        s.semester_name,
        s.start_date

    ORDER BY s.start_date DESC

    LIMIT 6
");

$semesterStats = $semesterStatsStmt->fetchAll(
    PDO::FETCH_ASSOC
);


// Find the largest semester registration count
$maxSemesterRegistrations = 0;

foreach ($semesterStats as $semesterStat) {

    $count = (int)$semesterStat['active_registrations'];

    if ($count > $maxSemesterRegistrations) {
        $maxSemesterRegistrations = $count;
    }
}


// ========================================
// MOST POPULAR COURSES
// ========================================

$popularCoursesStmt = $conn->query("
    SELECT
        c.course_code,
        c.course_name,

        COUNT(r.id) AS total_registered

    FROM courses c

    LEFT JOIN registrations r
        ON r.course_id = c.id
        AND r.status = 'active'

    GROUP BY
        c.id,
        c.course_code,
        c.course_name

    ORDER BY total_registered DESC

    LIMIT 5
");

$popularCourses = $popularCoursesStmt->fetchAll(
    PDO::FETCH_ASSOC
);

// Count students
$totalStudents = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();

// Count courses
$totalCourses = $conn->query(
    "SELECT COUNT(*) FROM courses"
)->fetchColumn();

// Count active registrations
$totalRegistrations = $conn->query(
    "SELECT COUNT(*) FROM registrations WHERE status = 'active'"
)->fetchColumn();

// Count departments
$totalDepartments = $conn->query(
    "SELECT COUNT(*) FROM departments"
)->fetchColumn();

// Recent registrations
$sql = "SELECT
            u.full_name,
            u.email,
            c.course_code,
            c.course_name,
            r.registration_date,
            r.status

        FROM registrations r

        JOIN users u ON r.user_id = u.id

        JOIN courses c ON r.course_id = c.id

        ORDER BY r.registration_date DESC

        LIMIT 10";

$recentStmt = $conn->query($sql);
$recentRegistrations = $recentStmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body>

<div class="admin-container">

    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <div class="admin-logo">
            <h2>CRMS</h2>
            <p>Administration Panel</p>
        </div>

        <nav>

            <a href="dashboard.php" class="active">
                Dashboard
            </a>

            <a href="manage_courses.php">
                Manage Courses
            </a>

            <a href="view_students.php">
                View Students
            </a>

            <a href="manage_registrations.php">
                Manage Registrations
            </a>
           <a href="registration_reports.php">
           Registration Reports
         </a>
         <a href="department_summary.php">
            Department Summary
         </a>
         <a href="manage_semesters.php">
            Manage Semesters
           </a>
           <a href="assign_courses.php">
             Assign Courses to Semesters
            </a>
            <a href="semester_report.php">
              Semester Registration Report
             </a>
           <a href="manage_students.php">
                 Manage Students
             </a>
             
        </nav>

        <form action="../auth/logout.php" method="POST"
              class="admin-logout">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <button type="submit">
                Logout
            </button>

        </form>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="admin-main">

        <header class="admin-header">

            <h2>Administrator Dashboard</h2>

            <span>
                Welcome, <?= e($_SESSION['full_name']) ?>
            </span>

        </header>


        <section class="admin-welcome">

            <h1>Welcome to CRMS Administration</h1>

            <p>
                Manage university courses, students and registrations
                from one place.
            </p>

        </section>
        
<!-- ADMIN DASHBOARD STATISTICS -->

<section class="admin-stats-grid">

    <div class="admin-stat-card">

        <div class="admin-stat-icon">👨‍🎓</div>

        <h3>Total Students</h3>

        <p>
            <?= (int)$adminStats['total_students'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">📚</div>

        <h3>Total Courses</h3>

        <p>
            <?= (int)$adminStats['total_courses'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">📝</div>

        <h3>Total Registrations</h3>

        <p>
            <?= (int)$adminStats['total_registrations'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">✅</div>

        <h3>Active Registrations</h3>

        <p>
            <?= (int)$adminStats['active_registrations'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">❌</div>

        <h3>Cancelled Registrations</h3>

        <p>
            <?= (int)$adminStats['cancelled_registrations'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">🏢</div>

        <h3>Total Departments</h3>

        <p>
            <?= (int)$adminStats['total_departments'] ?>
        </p>

    </div>


    <div class="admin-stat-card">

        <div class="admin-stat-icon">📅</div>

        <h3>Open Semesters</h3>

        <p>
            <?= (int)$adminStats['open_semesters'] ?>
        </p>

    </div>

</section>

         
        <!-- STATISTICS -->

        <section class="admin-stats">

            <div class="admin-stat-card">

                <h3>Total Students</h3>

                <p><?= (int)$totalStudents ?></p>

            </div>

            <div class="admin-stat-card">

                <h3>Total Courses</h3>

                <p><?= (int)$totalCourses ?></p>

            </div>

            <div class="admin-stat-card">

                <h3>Active Registrations</h3>

                <p><?= (int)$totalRegistrations ?></p>

            </div>

            <div class="admin-stat-card">

                <h3>Departments</h3>

                <p><?= (int)$totalDepartments ?></p>

            </div>

        </section>

<!-- REGISTRATION CHART -->

<section class="admin-dashboard-card">

    <h2>Active Registrations by Semester</h2>

    <p>
        View the number of active student registrations
        in each academic semester.
    </p>

    <?php if (!empty($semesterStats)): ?>

        <?php foreach ($semesterStats as $semester): ?>

            <?php

                $registrationCount =
                    (int)$semester['active_registrations'];

                $barWidth = $maxSemesterRegistrations > 0
                    ? ($registrationCount / $maxSemesterRegistrations) * 100
                    : 0;

            ?>

            <div class="semester-chart-item">

                <div class="semester-chart-label">

                    <span>
                        <?= htmlspecialchars(
                            $semester['academic_year'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        -

                        <?= htmlspecialchars(
                            $semester['semester_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                    <strong>
                        <?= $registrationCount ?>
                    </strong>

                </div>

                <div class="semester-chart-track">

                    <div
                        class="semester-chart-bar"
                        style="width: <?= number_format(
                            $barWidth,
                            2,
                            '.',
                            ''
                        ) ?>%;"
                    ></div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No academic semesters available.</p>

    <?php endif; ?>

</section>
    
<!-- MOST POPULAR COURSES -->

<section class="admin-dashboard-card">

    <h2>Most Registered Courses</h2>

    <div style="overflow-x:auto;">

        <table class="admin-report-table">

            <thead>

                <tr>
                    <th>No.</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Active Students</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!empty($popularCourses)): ?>

                    <?php foreach ($popularCourses as $index => $course): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $course['course_code'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $course['course_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= (int)$course['total_registered'] ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            No course registrations found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


        <!-- RECENT REGISTRATIONS -->

        <section class="admin-content-card">

            <h2>Recent Course Registrations</h2>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Student</th>
                            <th>Email</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($recentRegistrations as $registration): ?>

                            <tr>

                                <td><?= e($registration['full_name']) ?></td>

                                <td><?= e($registration['email']) ?></td>

                                <td><?= e($registration['course_code']) ?></td>

                                <td><?= e($registration['course_name']) ?></td>

                                <td><?= e($registration['registration_date']) ?></td>

                                <td><?= e($registration['status']) ?></td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($recentRegistrations) === 0): ?>

                            <tr>
                                <td colspan="6">No registrations found.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
