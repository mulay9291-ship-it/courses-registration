
<?php

// ==========================================
// 1. AUTHENTICATION AND DATABASE
// ==========================================

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

// ==========================================
// 2. HELPER FUNCTION
// ==========================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// 3. DEPARTMENT STATISTICS
// ==========================================

$sql = "

    SELECT

        d.id AS department_id,

        d.department_name,

        COUNT(DISTINCT c.id) AS total_courses,

        COUNT(
            DISTINCT CASE
                WHEN r.status = 'active'
                THEN r.id
            END
        ) AS total_registrations,

        COUNT(
            DISTINCT CASE
                WHEN r.status = 'active'
                THEN r.user_id
            END
        ) AS total_students

    FROM departments d

    LEFT JOIN courses c
        ON d.id = c.department_id

    LEFT JOIN registrations r
        ON c.id = r.course_id

    GROUP BY
        d.id,
        d.department_name

    ORDER BY
        total_registrations DESC,
        d.department_name ASC

";

$stmt = $conn->query($sql);

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 4. OVERALL STATISTICS
// ==========================================

$totalDepartments = count($departments);

$totalCourses = 0;
$totalRegistrations = 0;

$allStudents = [];

foreach ($departments as $department) {

    $totalCourses += (int)$department['total_courses'];

    $totalRegistrations +=
        (int)$department['total_registrations'];

}

// Count distinct students across the whole university.
// This avoids counting a student multiple times
// when registered in different departments.

$studentStmt = $conn->query("
    SELECT COUNT(DISTINCT user_id)
    FROM registrations
    WHERE status = 'active'
");

$totalStudents = (int)$studentStmt->fetchColumn();

// Find highest registration count

$mostPopularDepartment = 'No registrations yet';

if (!empty($departments) &&
    (int)$departments[0]['total_registrations'] > 0) {

    $mostPopularDepartment =
        $departments[0]['department_name'];

}

// Maximum value for chart bars

$maxRegistrations = 0;

foreach ($departments as $department) {

    $count = (int)$department['total_registrations'];

    if ($count > $maxRegistrations) {
        $maxRegistrations = $count;
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Department Summary - CRMS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

    <style>

/* =====================================
   SUMMARY CARDS
===================================== */

.summary-cards {

    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 18px;

    margin: 25px 0;

}

.summary-card {

    background: white;

    padding: 22px;

    border-radius: 10px;

    box-shadow: 0 2px 8px rgba(0,0,0,0.05);

    border-left: 4px solid #2563eb;

}

.summary-card h3 {

    font-size: 14px;

    color: #64748b;

    margin-bottom: 12px;

}

.summary-card h2 {

    font-size: 27px;

    color: #1e3a8a;

    overflow-wrap: anywhere;

}

/* =====================================
   DEPARTMENT TABLE
===================================== */

.department-table-container {

    overflow-x: auto;

    background: white;

    border-radius: 8px;

}

.department-table-container table {

    width: 100%;

    border-collapse: collapse;

}

.department-table-container th {

    background: #eff6ff;

    color: #1e3a8a;

    padding: 14px;

    text-align: left;

}

.department-table-container td {

    padding: 14px;

    border-bottom: 1px solid #e2e8f0;

}

.department-table-container tr:hover {

    background: #f8fafc;

}

/* =====================================
   BAR CHART
===================================== */

.chart-container {

    background: white;

    padding: 25px;

    border-radius: 10px;

    margin-top: 25px;

}

.chart-item {

    margin-bottom: 22px;

}

.chart-label {

    display: flex;

    justify-content: space-between;

    gap: 10px;

    margin-bottom: 8px;

    font-size: 14px;

}

.chart-track {

    width: 100%;

    height: 17px;

    background: #e2e8f0;

    border-radius: 20px;

    overflow: hidden;

}

.chart-fill {

    height: 100%;

    background: #2563eb;

    border-radius: 20px;

    min-width: 0;

}

.popular-label {

    background: #dcfce7;

    color: #166534;

    padding: 5px 9px;

    border-radius: 5px;

    font-size: 12px;

    font-weight: bold;

}

.empty-message {

    padding: 25px;

    text-align: center;

    color: #64748b;

}

/* =====================================
   RESPONSIVE DESIGN
===================================== */

@media(max-width: 900px) {

    .summary-cards {

        grid-template-columns: repeat(2, 1fr);

    }

}

@media(max-width: 550px) {

    .summary-cards {

        grid-template-columns: 1fr;

    }

}

    </style>

</head>

<body>

<div class="dashboard-container">

    <!-- =================================
         SIDEBAR
    ================================== -->

    <aside class="sidebar">

        <div class="logo">

            <h2>CRMS</h2>

            <p>Administrator Portal</p>

        </div>

        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="courses.php">
                Manage Courses
            </a>

            <a href="registration_reports.php">
                Registration Reports
            </a>

            <a href="department_summary.php"
               class="active">

                Department Summary

            </a>

        </nav>

        <form action="../auth/logout.php"
              method="POST"
              class="logout-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <button type="submit"
                    class="logout-button">

                Logout

            </button>

        </form>

    </aside>


    <!-- =================================
         MAIN CONTENT
    ================================== -->

    <main class="main-content">

        <header class="top-header">

            <h2>Department Registration Summary</h2>

            <a href="dashboard.php">
                Back to Dashboard
            </a>

        </header>


        <section class="content-card">

            <h2>University Department Overview</h2>

            <p class="page-description">

                View course and student registration statistics
                across university departments.

            </p>


            <!-- =================================
                 SUMMARY CARDS
            ================================== -->

            <div class="summary-cards">


                <div class="summary-card">

                    <h3>Total Departments</h3>

                    <h2><?= $totalDepartments ?></h2>

                </div>


                <div class="summary-card">

                    <h3>Total Courses</h3>

                    <h2><?= $totalCourses ?></h2>

                </div>


                <div class="summary-card">

                    <h3>Active Registrations</h3>

                    <h2><?= $totalRegistrations ?></h2>

                </div>


                <div class="summary-card">

                    <h3>Registered Students</h3>

                    <h2><?= $totalStudents ?></h2>

                </div>


            </div>


            <!-- =================================
                 MOST POPULAR DEPARTMENT
            ================================== -->

            <div class="chart-container">

                <h3>Most Popular Department</h3>

                <br>

                <h2 style="color:#1e3a8a;">

                    <?= e($mostPopularDepartment) ?>

                </h2>

                <p class="page-description">

                    Department with the highest number
                    of active course registrations.

                </p>

            </div>


            <!-- =================================
                 DEPARTMENT TABLE
            ================================== -->

            <div class="chart-container">

                <h3>Department Statistics</h3>

                <br>

                <div class="department-table-container">

                    <table>

                        <thead>

                            <tr>

                                <th>Department</th>

                                <th>Total Courses</th>

                                <th>Registered Students</th>

                                <th>Active Registrations</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php if (count($departments) > 0): ?>

                                <?php foreach ($departments as $department): ?>

                                    <tr>

                                        <td>

                                            <strong>

                                                <?= e(
                                                    $department['department_name']
                                                ) ?>

                                            </strong>

                                        </td>


                                        <td>

                                            <?= (int)$department['total_courses'] ?>

                                        </td>


                                        <td>

                                            <?= (int)$department['total_students'] ?>

                                        </td>


                                        <td>

                                            <?= (int)$department['total_registrations'] ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="4"
                                        class="empty-message">

                                        No departments found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- =================================
                 DEPARTMENT BAR CHART
            ================================== -->

            <div class="chart-container">

                <h3>Department Registration Comparison</h3>

                <p class="page-description">

                    Comparison based on active course registrations.

                </p>

                <br>


                <?php if (count($departments) > 0): ?>


                    <?php foreach ($departments as $department): ?>

                        <?php

                        $registrationCount =
                            (int)$department['total_registrations'];

                        $percentage = $maxRegistrations > 0
                            ? ($registrationCount / $maxRegistrations) * 100
                            : 0;

                        ?>

                        <div class="chart-item">


                            <div class="chart-label">

                                <strong>

                                    <?= e(
                                        $department['department_name']
                                    ) ?>

                                </strong>


                                <span>

                                    <?= $registrationCount ?>

                                </span>

                            </div>


                            <div class="chart-track">

                                <div class="chart-fill"

                                     style="width: <?= $percentage ?>%;">

                                </div>

                            </div>


                        </div>

                    <?php endforeach; ?>


                <?php else: ?>


                    <p class="empty-message">

                        No department statistics available.

                    </p>


                <?php endif; ?>


            </div>


        </section>

    </main>

</div>

</body>

</html>
