
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";

$user_id = (int) $_SESSION['user_id'];

// Get all registration history for the logged-in student
$sql = "
    SELECT
        r.id AS registration_id,
        r.status,
        r.registration_date,
        c.course_code,
        c.course_name,
        c.credit_hour,
        d.department_name
    FROM registrations r
    INNER JOIN courses c
        ON r.course_id = c.id
    LEFT JOIN departments d
        ON c.department_id = d.id
    WHERE r.user_id = ?
    ORDER BY r.registration_date DESC, r.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary information
$total = count($registrations);
$active = 0;
$cancelled = 0;

foreach ($registrations as $registration) {
    if ($registration['status'] === 'active') {
        $active++;
    } elseif ($registration['status'] === 'cancelled') {
        $cancelled++;
    }
}

function escapeHistory($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registration History</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 8px;
            color: #1e293b;
        }

        .header p {
            color: #64748b;
        }

        .summary {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #0000000d;
        }

        .summary-card h3 {
            margin: 0 0 12px;
            color: #64748b;
            font-size: 15px;
        }

        .summary-card p {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
            color: #1e293b;
        }

        .table-container {
            background: white;
            padding: 22px;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 2px 8px #0000000d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f8fafc;
            color: #475569;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .active {
            background: #dcfce7;
            color: #166534;
        }

        .cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #64748b;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 18px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .back-link:hover {
            background: #1d4ed8;
        }

        @media print {
            .back-link {
                display: none;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>My Registration History</h1>
        <p>
            View all your course registration records
            and their current status.
        </p>
    </div>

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

    <div class="table-container">

        <h2>Registration Records</h2>

        <?php if (count($registrations) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Department</th>
                        <th>Credit Hour</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($registrations as $index => $registration): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= escapeHistory($registration['course_code']) ?>
                        </td>

                        <td>
                            <?= escapeHistory($registration['course_name']) ?>
                        </td>

                        <td>
                            <?= escapeHistory(
                                $registration['department_name'] ?? 'Not assigned'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeHistory($registration['credit_hour']) ?>
                        </td>

                        <td>
                            <?= escapeHistory(
                                $registration['registration_date']
                            ) ?>
                        </td>

                        <td>
                            <span class="status
                                <?= $registration['status'] === 'active'
                                    ? 'active'
                                    : 'cancelled' ?>">
                                <?= escapeHistory($registration['status']) ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                <h3>No Registration History Found</h3>
                <p>You have not registered for any courses yet.</p>
            </div>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back-link">
        Back to Dashboard
    </a>

</div>

</body>
</html>
