
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

$sql = "SELECT
            c.id,
            c.course_code,
            c.course_name,
            c.credit_hour,
            c.capacity,
            d.department_name,
            COUNT(r.id) AS registered_students

        FROM courses c

        JOIN departments d ON c.department_id = d.id

        LEFT JOIN registrations r
            ON c.id = r.course_id
            AND r.status = 'active'

        GROUP BY
            c.id,
            c.course_code,
            c.course_name,
            c.credit_hour,
            c.capacity,
            d.department_name

        ORDER BY c.course_code";

$courses = $conn->query($sql)->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$messages = [
    'added' => 'Course added successfully.',
    'updated' => 'Course updated successfully.',
    'deleted' => 'Course deleted successfully.',
    'error' => 'Something went wrong.',
    'hasregistrations' => 'This course has registration history and cannot be deleted.',
    'notfound' => 'Course not found.'
];

$message = $messages[$_GET['message'] ?? ''] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Courses</title>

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

            <a href="manage_courses.php" class="active">
                Manage Courses
            </a>

            <a href="view_students.php">View Students</a>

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

            <h2>Manage Courses</h2>

            <a href="dashboard.php">Dashboard</a>

        </header>


        <section class="admin-content-card">

            <div class="admin-section-heading">

                <h2>University Courses</h2>

                <a href="add_course.php" class="add-button">
                    + Add New Course
                </a>

            </div>

            <?php if ($message !== ''): ?>

                <div class="admin-notice">
                    <?= e($message) ?>
                </div>

            <?php endif; ?>


            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Credits</th>
                            <th>Capacity</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($courses as $course): ?>

                            <tr>

                                <td><?= e($course['course_code']) ?></td>

                                <td><?= e($course['course_name']) ?></td>

                                <td><?= e($course['department_name']) ?></td>

                                <td><?= (int)$course['credit_hour'] ?></td>

                                <td><?= (int)$course['capacity'] ?></td>

                                <td><?= (int)$course['registered_students'] ?></td>

                                <td>

                                    <div class="action-buttons">

                                        <a class="edit-button"
                                           href="edit_course.php?id=<?= (int)$course['id'] ?>">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="delete_course.php"
                                              onsubmit="return confirm('Are you sure you want to delete this course?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                   name="course_id"
                                                   value="<?= (int)$course['id'] ?>">

                                            <button type="submit"
                                                    class="delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($courses) === 0): ?>

                            <tr>
                                <td colspan="7">No courses found.</td>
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
