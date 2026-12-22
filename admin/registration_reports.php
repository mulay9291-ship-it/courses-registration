
<?php

// ==========================================
// 1. AUTHENTICATION AND DATABASE CONNECTION
// ==========================================

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

// ==========================================
// 2. HELPER FUNCTIONS
// ==========================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// 3. SEARCH AND FILTER VALUES
// ==========================================

$search = trim($_GET['search'] ?? '');

$status = $_GET['status'] ?? '';

$department_id = filter_var(
    $_GET['department_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (
    $department_id === false ||
    $department_id === null ||
    $department_id <= 0
) {
    $department_id = '';
}

$allowedStatuses = ['active', 'cancelled'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// ==========================================
// 4. GET DEPARTMENTS
// ==========================================

$departmentStmt = $conn->query("
    SELECT id, department_name
    FROM departments
    ORDER BY department_name ASC
");

$departments = $departmentStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 5. REGISTRATION SUMMARY
// ==========================================

$totalStmt = $conn->query("
    SELECT COUNT(*) FROM registrations
");

$totalRegistrations = (int)$totalStmt->fetchColumn();

$activeStmt = $conn->query("
    SELECT COUNT(*)
    FROM registrations
    WHERE status = 'active'
");

$activeRegistrations = (int)$activeStmt->fetchColumn();

$cancelledStmt = $conn->query("
    SELECT COUNT(*)
    FROM registrations
    WHERE status = 'cancelled'
");

$cancelledRegistrations = (int)$cancelledStmt->fetchColumn();

$studentStmt = $conn->query("
    SELECT COUNT(DISTINCT user_id)
    FROM registrations
    WHERE status = 'active'
");

$registeredStudents = (int)$studentStmt->fetchColumn();

// ==========================================
// 6. BUILD REPORT QUERY
// ==========================================

$sql = "

    SELECT

        r.id AS registration_id,

        r.registration_date,

        r.status,

        u.id AS student_id,

        u.full_name,

        u.email,

        c.course_code,

        c.course_name,

        c.credit_hour,

        d.department_name

    FROM registrations r

    INNER JOIN users u
        ON r.user_id = u.id

    INNER JOIN courses c
        ON r.course_id = c.id

    LEFT JOIN departments d
        ON c.department_id = d.id

    WHERE 1 = 1

";

$params = [];

// Search student and course information

if ($search !== '') {

    $sql .= "
        AND (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR c.course_code LIKE ?
            OR c.course_name LIKE ?
        )
    ";

    $keyword = "%$search%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

}

// Filter by registration status

if ($status !== '') {

    $sql .= " AND r.status = ? ";

    $params[] = $status;

}

// Filter by department

if ($department_id !== '') {

    $sql .= " AND c.department_id = ? ";

    $params[] = $department_id;

}

$sql .= "
    ORDER BY r.registration_date DESC, r.id DESC
";

// ==========================================
// 7. EXPORT REPORT TO CSV
// ==========================================

if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $exportStmt = $conn->prepare($sql);

    $exportStmt->execute($params);

    $exportRows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="registration_report.csv"'
    );

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Excel compatibility

    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Registration ID',
        'Student ID',
        'Student Name',
        'Email',
        'Course Code',
        'Course Name',
        'Department',
        'Credit Hours',
        'Registration Date',
        'Status'
    ]);

    foreach ($exportRows as $row) {

        $csvRow = [];

        $fields = [
            'registration_id',
            'student_id',
            'full_name',
            'email',
            'course_code',
            'course_name',
            'department_name',
            'credit_hour',
            'registration_date',
            'status'
        ];

        foreach ($fields as $field) {

            $value = (string)($row[$field] ?? '');

            // Protect spreadsheet users from formula injection

            if (preg_match('/^[\s]*[=+\-@]/', $value)) {
                $value = "'" . $value;
            }

            $csvRow[] = $value;

        }

        fputcsv($output, $csvRow);

    }

    fclose($output);

    exit;

}

// ==========================================
// 8. GET REPORT RECORDS
// ==========================================

$stmt = $conn->prepare($sql);

$stmt->execute($params);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registration Reports - CRMS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

    <style>

/* ========================================
   REPORT DASHBOARD
======================================== */

.report-summary {

    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 20px;

    margin: 25px 0;

}

.report-card {

    background: white;

    padding: 22px;

    border-radius: 10px;

    border-bottom: 4px solid #2563eb;

    box-shadow: 0 2px 8px rgba(0,0,0,0.05);

}

.report-card h3 {

    color: #64748b;

    font-size: 14px;

    margin-bottom: 12px;

}

.report-card h2 {

    color: #1e3a8a;

    font-size: 30px;

}

/* ========================================
   SEARCH AND FILTER
======================================== */

.report-filter {

    background: white;

    padding: 20px;

    border-radius: 10px;

    margin-bottom: 20px;

}

.report-filter form {

    display: flex;

    gap: 12px;

    flex-wrap: wrap;

}

.report-filter input,
.report-filter select {

    padding: 12px;

    border: 1px solid #cbd5e1;

    border-radius: 6px;

    flex: 1;

    min-width: 160px;

}

.report-filter button {

    background: #2563eb;

    color: white;

    border: none;

    padding: 12px 20px;

    border-radius: 6px;

    cursor: pointer;

}

.report-filter a {

    padding: 12px 18px;

    background: #e2e8f0;

    color: #334155;

    text-decoration: none;

    border-radius: 6px;

}

/* ========================================
   REPORT TABLE
======================================== */

.report-table-container {

    overflow-x: auto;

}

.report-table-container table {

    width: 100%;

    border-collapse: collapse;

}

.report-table-container th {

    background: #eff6ff;

    color: #1e3a8a;

    padding: 13px;

    text-align: left;

    white-space: nowrap;

}

.report-table-container td {

    padding: 13px;

    border-bottom: 1px solid #e2e8f0;

}

.report-table-container tr:hover {

    background: #f8fafc;

}

/* ========================================
   STATUS
======================================== */

.status-badge {

    display: inline-block;

    padding: 6px 10px;

    border-radius: 5px;

    font-size: 12px;

    font-weight: bold;

}

.status-active {

    background: #dcfce7;

    color: #166534;

}

.status-cancelled {

    background: #fee2e2;

    color: #991b1b;

}

/* ========================================
   REPORT ACTIONS
======================================== */

.report-actions {

    display: flex;

    gap: 12px;

    margin-bottom: 20px;

    flex-wrap: wrap;

}

.export-button,
.print-button {

    padding: 11px 18px;

    border: none;

    border-radius: 6px;

    text-decoration: none;

    cursor: pointer;

    font-size: 14px;

}

.export-button {

    background: #15803d;

    color: white;

}

.print-button {

    background: #334155;

    color: white;

}

.no-results {

    text-align: center;

    padding: 30px;

    color: #64748b;

}

@media(max-width: 900px) {

    .report-summary {

        grid-template-columns: repeat(2, 1fr);

    }

}

@media(max-width: 550px) {

    .report-summary {

        grid-template-columns: 1fr;

    }

    .report-filter form {

        flex-direction: column;

    }

}

@media print {

    .sidebar,
    .top-header,
    .report-filter,
    .report-actions {

        display: none !important;

    }

    .main-content {

        margin: 0 !important;

        padding: 10px !important;

    }

    .report-card {

        border: 1px solid #ddd;

    }

    body {

        background: white;

    }

}

    </style>

</head>

<body>


<div class="dashboard-container">


    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">

            <h2>CRMS</h2>

            <p>Administrator Portal</p>

        </div>


        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="registration_reports.php"
               class="active">

                Registration Reports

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


    <!-- MAIN CONTENT -->

    <main class="main-content">


        <header class="top-header">

            <h2>Registration Reports</h2>

            <span>Administrator Panel</span>

        </header>


        <section class="content-card">


            <h2>University Registration Overview</h2>

            <p class="page-description">

                Monitor student course registrations and generate reports.

            </p>


            <!-- SUMMARY CARDS -->

            <div class="report-summary">


                <div class="report-card">

                    <h3>Total Registrations</h3>

                    <h2><?= $totalRegistrations ?></h2>

                </div>


                <div class="report-card">

                    <h3>Active Registrations</h3>

                    <h2><?= $activeRegistrations ?></h2>

                </div>


                <div class="report-card">

                    <h3>Cancelled Registrations</h3>

                    <h2><?= $cancelledRegistrations ?></h2>

                </div>


                <div class="report-card">

                    <h3>Registered Students</h3>

                    <h2><?= $registeredStudents ?></h2>

                </div>


            </div>


            <!-- SEARCH AND FILTER -->

            <div class="report-filter">

                <h3>Search Registration Records</h3>

                <br>

                <form method="GET">


                    <input
                        type="text"
                        name="search"
                        placeholder="Student name, email or course..."
                        value="<?= e($search) ?>"
                    >


                    <select name="department_id">

                        <option value="">
                            All Departments
                        </option>


                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?= (int)$department['id'] ?>"
                                <?= (string)$department_id === (string)$department['id']
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= e($department['department_name']) ?>

                            </option>

                        <?php endforeach; ?>


                    </select>


                    <select name="status">

                        <option value="">
                            All Statuses
                        </option>

                        <option value="active"
                            <?= $status === 'active' ? 'selected' : '' ?>>

                            Active

                        </option>

                        <option value="cancelled"
                            <?= $status === 'cancelled' ? 'selected' : '' ?>>

                            Cancelled

                        </option>

                    </select>


                    <button type="submit">
                        Search
                    </button>


                    <a href="registration_reports.php">
                        Clear
                    </a>


                </form>

            </div>


            <!-- REPORT ACTIONS -->

            <div class="report-actions">


                <a
                    class="export-button"
                    href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>"
                >

                    Export to CSV

                </a>


                <button
                    type="button"
                    class="print-button"
                    onclick="window.print()"
                >

                    Print Report

                </button>


            </div>


            <!-- REGISTRATION TABLE -->

            <h3>Registration Records</h3>

            <br>


            <div class="report-table-container">


                <table>


                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Student Name</th>

                            <th>Email</th>

                            <th>Course Code</th>

                            <th>Course Name</th>

                            <th>Department</th>

                            <th>Credit Hours</th>

                            <th>Registration Date</th>

                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php if (count($reports) > 0): ?>


                            <?php foreach ($reports as $report): ?>


                                <tr>


                                    <td>

                                        <?= (int)$report['registration_id'] ?>

                                    </td>


                                    <td>

                                        <?= e($report['full_name']) ?>

                                    </td>


                                    <td>

                                        <?= e($report['email']) ?>

                                    </td>


                                    <td>

                                        <?= e($report['course_code']) ?>

                                    </td>


                                    <td>

                                        <?= e($report['course_name']) ?>

                                    </td>


                                    <td>

                                        <?= e(
                                            $report['department_name'] ?? 'Not assigned'
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= (int)$report['credit_hour'] ?>

                                    </td>


                                    <td>

                                        <?= e($report['registration_date']) ?>

                                    </td>


                                    <td>


                                        <?php if ($report['status'] === 'active'): ?>


                                            <span class="status-badge status-active">

                                                Active

                                            </span>


                                        <?php else: ?>


                                            <span class="status-badge status-cancelled">

                                                Cancelled

                                            </span>


                                        <?php endif; ?>


                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>


                            <tr>

                                <td colspan="9"
                                    class="no-results">

                                    No registration records found.

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>


                </table>


            </div>


            <p style="margin-top:20px;color:#64748b;">

                Total records displayed:

                <strong><?= count($reports) ?></strong>

            </p>


        </section>


    </main>


</div>


</body>

</html>
