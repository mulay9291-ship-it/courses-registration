
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

$sql = "SELECT
            u.id,
            u.full_name,
            u.email,
            u.created_at,
            d.department_name,
            COUNT(r.id) AS registered_courses

        FROM users u

        LEFT JOIN departments d
            ON u.department_id = d.id

        LEFT JOIN registrations r
            ON u.id = r.user_id
            AND r.status = 'active'

        WHERE u.role = 'student'

        GROUP BY
            u.id,
            u.full_name,
            u.email,
            u.created_at,
            d.department_name

        ORDER BY u.id DESC";

$students = $conn->query($sql)->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Students</title>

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

            <a href="manage_courses.php">Manage Courses</a>

            <a href="view_students.php" class="active">
                View Students
            </a>

            <a href="manage_registrations.php">
                Manage Registrations
            </a>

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

            <h2>Registered Students</h2>

            <a href="dashboard.php">Dashboard</a>

        </header>


        <section class="admin-content-card">

            <h2>Student Information</h2>

            <p class="admin-description">
                View all students registered in the system.
            </p>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Registered Courses</th>
                            <th>Account Created</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($students as $student): ?>

                            <tr>

                                <td><?= (int)$student['id'] ?></td>

                                <td><?= e($student['full_name']) ?></td>

                                <td><?= e($student['email']) ?></td>

                                <td>
                                    <?= e($student['department_name'] ?? 'Not assigned') ?>
                                </td>

                                <td>
                                    <?= (int)$student['registered_courses'] ?>
                                </td>

                                <td><?= e($student['created_at']) ?></td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($students) === 0): ?>

                            <tr>
                                <td colspan="6">No students found.</td>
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
