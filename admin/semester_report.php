
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Get selected semester
$semester_id = filter_var(
    $_GET['semester_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (
    $semester_id === false ||
    $semester_id === null ||
    $semester_id <= 0
) {
    $semester_id = '';
}

// Fetch semesters
$semesterStmt = $conn->query("
    SELECT id, academic_year, semester_name
    FROM semesters
    ORDER BY academic_year DESC, semester_name ASC
");

$semesters = $semesterStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch semester report
$sql = "
    SELECT
        u.full_name,
        u.email,
        c.course_code,
        c.course_name,
        c.credit_hour,
        d.department_name,
        s.academic_year,
        s.semester_name,
        r.status,
        r.registration_date
    FROM registrations r
    INNER JOIN users u
        ON r.user_id = u.id
    INNER JOIN courses c
        ON r.course_id = c.id
    LEFT JOIN departments d
        ON c.department_id = d.id
    INNER JOIN semesters s
        ON c.semester_id = s.id
";

$params = [];

if ($semester_id !== '') {
    $sql .= " WHERE s.id = ? ";
    $params[] = $semester_id;
}

$sql .= "
    ORDER BY
        s.academic_year DESC,
        s.semester_name ASC,
        u.full_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Protect CSV files from spreadsheet formula injection
function csvSafe($value): string
{
    $value = (string)($value ?? '');

    if (preg_match('/^[\x00-\x20]*[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

// EXPORT REPORT TO CSV
if (($_GET['export'] ?? '') === 'csv') {

    $filename = 'semester_registration_report_' .
                date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="' .
        $filename . '"'
    );

    $output = fopen('php://output', 'wb');

    if ($output === false) {
        exit;
    }

    // UTF-8 BOM helps Excel display text correctly
    fwrite($output, "\xEF\xBB\xBF");

    // CSV column headings
    $headers = [
        'Student Name',
        'Email',
        'Course Code',
        'Course Name',
        'Department',
        'Academic Year',
        'Semester',
        'Credit Hour',
        'Registration Status',
        'Registration Date'
    ];

    fputcsv($output, $headers, ',', '"', '\\');

    // Export each registration
    foreach ($reports as $report) {

        $row = [
            $report['full_name'],
            $report['email'],
            $report['course_code'],
            $report['course_name'],
            $report['department_name'] ?? 'N/A',
            $report['academic_year'],
            $report['semester_name'],
            $report['credit_hour'],
            $report['status'],
            $report['registration_date']
        ];

        $safeRow = array_map('csvSafe', $row);

        fputcsv($output, $safeRow, ',', '"', '\\');
    }

    fclose($output);

    exit;
}

// Summary
$total = count($reports);
$active = 0;
$cancelled = 0;

foreach ($reports as $report) {
    if ($report['status'] === 'active') {
        $active++;
    } elseif ($report['status'] === 'cancelled') {
        $cancelled++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Semester Registration Report</title>

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.report-container {
    padding: 25px;
}

.summary {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin: 20px 0;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    min-width: 160px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}

.summary-card h3 {
    margin: 0 0 10px;
    color: #555;
}

.summary-card p {
    font-size: 25px;
    font-weight: bold;
    margin: 0;
}

.filter-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filter-form select,
.filter-form button {
    padding: 10px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.report-table th,
.report-table td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

.report-table th {
    background: #f1f3f5;
}

.status-active {
    color: green;
    font-weight: bold;
}

.status-cancelled {
    color: #c0392b;
    font-weight: bold;
}

.table-wrapper {
    overflow-x: auto;
}

@media print {
    .filter-form,
    .no-print {
        display: none !important;
    }

    .report-container {
        padding: 0;
    }
}
</style>
</head>

<body>

<div class="report-container">

    <h2>Semester-Wise Registration Report</h2>

    <p>View student course registrations by academic semester.</p>

    <div class="summary">

        <div class="summary-card">
            <h3>Total Registrations</h3>
            <p><?= $total ?></p>
        </div>

        <div class="summary-card">
            <h3>Active Registrations</h3>
            <p><?= $active ?></p>
        </div>

        <div class="summary-card">
            <h3>Cancelled Registrations</h3>
            <p><?= $cancelled ?></p>
        </div>

    </div>

    <form method="GET" class="filter-form">

        <select name="semester_id">
            <option value="">All Semesters</option>

            <?php foreach ($semesters as $semester): ?>

                <option
                    value="<?= (int)$semester['id'] ?>"
                    <?= (string)$semester_id ===
                        (string)$semester['id']
                        ? 'selected'
                        : '' ?>
                >
                    <?= e(
                        $semester['academic_year'] . " - " .
                        $semester['semester_name']
                    ) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Filter</button>

        <a href="semester_report.php">Clear Filter</a>

    </form>

   
<div class="no-print" style="margin-bottom:15px;">

    <a
        href="semester_report.php?<?= e(http_build_query([
            'semester_id' => $semester_id,
            'export' => 'csv'
        ])) ?>"
        style="display:inline-block;
               padding:10px 15px;
               background:#198754;
               color:white;
               text-decoration:none;
               border-radius:5px;
               margin-right:10px;"
    >
        Export CSV
    </a>

    <button onclick="window.print()">
        Print Report
    </button>

</div>


    <div class="table-wrapper">

        <table class="report-table">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Student Name</th>
                    <th>Email</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Credit</th>
                    <th>Status</th>
                    <th>Registration Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($reports) > 0): ?>

                <?php foreach ($reports as $index => $report): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e($report['full_name']) ?></td>
                        <td><?= e($report['email']) ?></td>
                        <td><?= e($report['course_code']) ?></td>
                        <td><?= e($report['course_name']) ?></td>
                        <td><?= e($report['department_name'] ?? 'N/A') ?></td>

                        <td>
                            <?= e(
                                $report['academic_year'] . " - " .
                                $report['semester_name']
                            ) ?>
                        </td>

                        <td><?= e($report['credit_hour']) ?></td>

                        <td>
                            <?php if ($report['status'] === 'active'): ?>
                                <span class="status-active">Active</span>
                            <?php else: ?>
                                <span class="status-cancelled">Cancelled</span>
                            <?php endif; ?>
                        </td>

                        <td><?= e($report['registration_date']) ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="10">
                        No registration records found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p class="no-print" style="margin-top:20px;">
        <a href="dashboard.php">Back to Admin Dashboard</a>
    </p>

</div>

</body>
</html>
