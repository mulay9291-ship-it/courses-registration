
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

$message = "";

$messages = [
    'cancelled' => 'Registration cancelled successfully.',
    'notfound' => 'Registration was not found or is already cancelled.',
    'invalid' => 'Invalid request.',
    'error' => 'Something went wrong.'
];

$message = $messages[$_GET['message'] ?? ''] ?? '';

// Process administrator cancellation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        header("Location: manage_registrations.php?message=invalid");
        exit;

    }

    $registration_id = filter_var(
        $_POST['registration_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!$registration_id || $registration_id <= 0) {

        header("Location: manage_registrations.php?message=invalid");
        exit;

    }

    $stmt = $conn->prepare(
        "UPDATE registrations
         SET status = 'cancelled'
         WHERE id = ? AND status = 'active'"
    );

    $stmt->execute([$registration_id]);

    if ($stmt->rowCount() > 0) {

        header("Location: manage_registrations.php?message=cancelled");

    } else {

        header("Location: manage_registrations.php?message=notfound");

    }

    exit;
}

// Get all registration records
$sql = "SELECT
            r.id,
            r.registration_date,
            r.status,
            u.full_name,
            u.email,
            c.course_code,
            c.course_name

        FROM registrations r

        JOIN users u ON r.user_id = u.id

        JOIN courses c ON r.course_id = c.id

        ORDER BY r.registration_date DESC";

$registrations = $conn->query($sql)->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Registrations</title>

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

            <a href="view_students.php">View Students</a>

            <a href="manage_registrations.php" class="active">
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

            <h2>Manage Registrations</h2>

            <a href="dashboard.php">Dashboard</a>

        </header>


        <section class="admin-content-card">

            <h2>All Course Registrations</h2>

            <?php if ($message !== ''): ?>

                <div class="admin-notice">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>


            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Email</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($registrations as $registration): ?>

                            <tr>

                                <td><?= (int)$registration['id'] ?></td>

                                <td><?= e($registration['full_name']) ?></td>

                                <td><?= e($registration['email']) ?></td>

                                <td><?= e($registration['course_code']) ?></td>

                                <td><?= e($registration['course_name']) ?></td>

                                <td><?= e($registration['registration_date']) ?></td>

                                <td>
                                    <span class="status-label">
                                        <?= e($registration['status']) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($registration['status'] === 'active'): ?>

                                        <form method="POST"
                                              onsubmit="return confirm('Cancel this student registration?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                   name="registration_id"
                                                   value="<?= (int)$registration['id'] ?>">

                                            <button type="submit"
                                                    class="delete-button">
                                                Cancel
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span>Cancelled</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($registrations) === 0): ?>

                            <tr>
                                <td colspan="8">No registrations found.</td>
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
