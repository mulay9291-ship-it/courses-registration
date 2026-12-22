
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/flash_messages.php";

$user_id = $_SESSION['user_id'];

// Retrieve registered courses
$sql = "SELECT
            r.id AS registration_id,
            c.course_code,
            c.course_name,
            c.credit_hour,
            d.department_name,
            r.registration_date

        FROM registrations r

        JOIN courses c
            ON r.course_id = c.id

        JOIN departments d
            ON c.department_id = d.id

        WHERE r.user_id = ?
        AND r.status = 'active'

        ORDER BY r.registration_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);

$courses = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$messages = [
    'success' => 'Registration completed successfully.',
    'cancelled' => 'Course registration cancelled successfully.',
    'notfound' => 'Registration was not found or is already cancelled.',
    'invalid' => 'Invalid request. Please try again.',
    'error' => 'Something went wrong. Please try again.'
];

$message = $messages[$_GET['message'] ?? ''] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Courses</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>
<?= crms_render_flash() ?>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="logo">
            <h2>CRMS</h2>
            <p>University Portal</p>
        </div>

        <nav>

            <a href="dashboard.php">Dashboard</a>

            <a href="available_courses.php">Available Courses</a>

            <a href="my_courses.php" class="active">My Courses</a>

            <a href="profile.php">My Profile</a>

        </nav>

        <form action="../auth/logout.php" method="POST"
              class="logout-form">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <button type="submit" class="logout-button">
                Logout
            </button>

        </form>

    </aside>


    <main class="main-content">

        <header class="top-header">

            <h2>Registered Courses</h2>

            <a href="dashboard.php">Back to Dashboard</a>

        </header>


        <section class="content-card">

            <h2>My Courses</h2>

            <p class="page-description">
                View and manage your registered university courses.
            </p>

            <?php if ($message !== ''): ?>

                <div class="notice-message">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>


            <?php if (count($courses) > 0): ?>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Department</th>
                                <th>Credit Hours</th>
                                <th>Registration Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($courses as $course): ?>

                                <tr>

                                    <td><?= e($course['course_code']) ?></td>

                                    <td><?= e($course['course_name']) ?></td>

                                    <td><?= e($course['department_name']) ?></td>

                                    <td><?= (int)$course['credit_hour'] ?></td>

                                    <td><?= e($course['registration_date']) ?></td>

                                    <td>
                                        <span class="status registered">
                                            Active
                                        </span>
                                    </td>

                                    <td>

                                        <form method="POST"
                                              action="cancel_registration.php"
                                              onsubmit="return confirm('Are you sure you want to cancel this course registration?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                   name="registration_id"
                                                   value="<?= (int)$course['registration_id'] ?>">

                                            <button type="submit"
                                                    class="cancel-button">
                                                Cancel
                                            </button>

                                        </form>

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
                    Browse Available Courses
                </a>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
