
<?php

// ========================================
// 1. CONNECTION AND AUTHENTICATION
// ========================================

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/flash_messages.php";

// Make sure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Current logged-in student
$user_id = (int)$_SESSION['user_id'];


// ========================================
// 2. HELPER FUNCTION
// ========================================

function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// ========================================
// 3. SEARCH AND DEPARTMENT FILTER
// ========================================

$search = trim($_GET['search'] ?? '');

$department_id = filter_var(
    $_GET['department_id'] ?? '',
    FILTER_VALIDATE_INT
);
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
if ($department_id === false || $department_id === null || $department_id <= 0) {
    $department_id = '';
}


// ========================================
// 4. GET DEPARTMENTS
// ========================================

$departmentStmt = $conn->query("
    SELECT id, department_name
    FROM departments
    ORDER BY department_name ASC
");

$departments = $departmentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get academic semesters
$semesterStmt = $conn->query("
    SELECT id, academic_year, semester_name
    FROM semesters
    ORDER BY academic_year DESC, semester_name ASC
");

$semesters = $semesterStmt->fetchAll(PDO::FETCH_ASSOC);
// ========================================
// 5. GET COURSES
// ========================================

$sql = "

    SELECT

        c.id,
        c.course_code,
        c.course_name,
        c.credit_hour,
        c.capacity,
        c.description,
        d.department_name,
        s.academic_year,
        s.semester_name,
        s.registration_status,
        (
            SELECT COUNT(*)
            FROM registrations r
            WHERE r.course_id = c.id
            AND r.status = 'active'

        ) AS registered_count,

        EXISTS (

            SELECT 1
            FROM registrations r2

            WHERE r2.course_id = c.id
            AND r2.user_id = ?
            AND r2.status = 'active'

        ) AS is_registered

    FROM courses c

    LEFT JOIN departments d
        ON c.department_id = d.id
     LEFT JOIN semesters s
        ON c.semester_id = s.id
    WHERE (
        c.course_code LIKE ?
        OR c.course_name LIKE ?
    )

";

$params = [
    $user_id,
    "%$search%",
    "%$search%"
];


// Department filter

if ($department_id !== '') {

    $sql .= " AND c.department_id = ? ";

    $params[] = $department_id;

}

// Filter by academic semester
if ($semester_id !== '') {

    $sql .= " AND c.semester_id = ? ";

    $params[] = $semester_id;

}
// Order courses

$sql .= " ORDER BY c.course_code ASC ";


// Execute query

$stmt = $conn->prepare($sql);

$stmt->execute($params);

$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ========================================
// 6. SYSTEM NOTIFICATIONS
// ========================================

$messages = [

    'success' =>
        'Course registration completed successfully.',

    'duplicate' =>
        'You have already registered for this course.',

    'full' =>
        'Sorry, this course is already full.',

        'closed' =>
    'Registration for this course is currently closed.',

    'notfound' =>
        'The selected course does not exist.',

    'invalid' =>
        'Invalid request. Please try again.',

     'creditlimit' => 'Registration rejected. You cannot exceed 21 credit hours per semester.',

    'error' =>
        'Something went wrong. Please try again.'
];

$message = $messages[$_GET['message'] ?? ''] ?? '';

$messageType = ($_GET['message'] ?? '') === 'success'
    ? 'success'
    : 'error';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Available Courses - CRMS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

    <style>

/* ==================================
   AVAILABLE COURSES PAGE
================================== */

.course-search-container {
    background: white;
    padding: 22px;
    margin-bottom: 25px;
    border-radius: 10px;
}

.course-search-container h3 {
    color: #1e3a8a;
    margin-bottom: 15px;
}

.course-search-form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.course-search-form input,
.course-search-form select {
    flex: 1;
    min-width: 180px;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

.course-search-form button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    cursor: pointer;
}

.course-search-form button:hover {
    background: #1e40af;
}

.course-search-form a {
    background: #e2e8f0;
    color: #334155;
    padding: 12px 18px;
    text-decoration: none;
    border-radius: 6px;
}

.notice-message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.notice-message.success {
    background: #dcfce7;
    color: #166534;
}

.notice-message.error {
    background: #fee2e2;
    color: #991b1b;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: bold;
}

.status.registered {
    background: #dcfce7;
    color: #166534;
}

.status.full {
    background: #fee2e2;
    color: #991b1b;
}

.status.available {
    background: #dbeafe;
    color: #1e40af;
}

.register-button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 9px 14px;
    border-radius: 5px;
    cursor: pointer;
}

.register-button:hover {
    background: #1e40af;
}

.empty-message {
    padding: 25px;
    text-align: center;
    color: #64748b;
}

.table-responsive {
    overflow-x: auto;
}

@media(max-width: 600px) {

    .course-search-form {
        flex-direction: column;
    }

    .course-search-form input,
    .course-search-form select,
    .course-search-form button,
    .course-search-form a {
        width: 100%;
    }

}

    </style>

</head>


<body>

<div class="dashboard-container">


    <!-- ==================================
         SIDEBAR
    =================================== -->

    <aside class="sidebar">

        <div class="logo">

            <h2>CRMS</h2>

            <p>University Portal</p>

        </div>


        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="available_courses.php"
               class="active">

                Available Courses

            </a>

            <a href="my_courses.php">
                My Courses
            </a>

            <a href="profile.php">
                My Profile
            </a>

        </nav>


        <form action="../auth/logout.php"
              method="POST"
              class="logout-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <button type="submit"
                    class="logout-button">

                Logout

            </button>

        </form>

    </aside>


    <!-- ==================================
         MAIN CONTENT
    =================================== -->

    <main class="main-content">


        <header class="top-header">

            <h2>Available Courses</h2>

            <a href="dashboard.php">
                Back to Dashboard
            </a>

        </header>


        <section class="content-card">


            <h2>University Course List</h2>


            <p class="page-description">

                Select a course and register for your studies.

            </p>


            <!-- ==================================
                 NOTIFICATIONS
            =================================== -->

            <?php if ($message !== ''): ?>

                <div class="notice-message <?= escape($messageType) ?>">

                    <?= escape($message) ?>

                </div>

            <?php endif; ?>


            <!-- ==================================
                 SEARCH FORM
            =================================== -->

            <div class="course-search-container">

                <h3>Find Your Courses</h3>


                <form method="GET"
                      action="available_courses.php"
                      class="course-search-form">


                    <input
                        type="text"
                        name="search"
                        placeholder="Search by course name or code..."
                        value="<?= escape($search) ?>"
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

                                <?= escape($department['department_name']) ?>

                            </option>

                        <?php endforeach; ?>


                    </select>


<select name="semester_id">

    <option value="">All Academic Semesters</option>

    <?php foreach ($semesters as $semester): ?>

        <option
            value="<?= (int)$semester['id'] ?>"
            <?= (string)$semester_id === (string)$semester['id']
                ? 'selected'
                : '' ?>
        >
            <?= escape(
                $semester['academic_year'] . ' - ' .
                $semester['semester_name']
            ) ?>
        </option>

    <?php endforeach; ?>

</select>

                    <button type="submit">
                        Search
                    </button>


                    <a href="available_courses.php">
                        Clear
                    </a>


                </form>

            </div>


            <!-- ==================================
                 COURSE TABLE
            =================================== -->


            <?php if (count($courses) > 0): ?>


                <div class="table-responsive">


                    <table>


                        <thead>

                            <tr>

                                <th>Code</th>

                                <th>Course Name</th>

                                <th>Department</th>

                               <th>Academic Semester</th>

                                <th>Credit</th>

                                <th>Capacity</th>

                                <th>Registered</th>

                                <th>Available Seats</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php foreach ($courses as $course): ?>


                                <?php

                                // Calculate available seats

                                $capacity = (int)$course['capacity'];

                                $registered = (int)$course['registered_count'];

                                $available = max(
                                    0,
                                    $capacity - $registered
                                );

                                $isFull = $available <= 0;

                                $isRegistered = (bool)$course['is_registered'];

                                ?>


                                <tr>


                                    <td>

                                        <?= escape($course['course_code']) ?>

                                    </td>


                                    <td>

                                        <?= escape($course['course_name']) ?>

                                    </td>


                                    <td>

                                        <?= escape(
                                            $course['department_name'] ?? 'Not assigned'
                                        ) ?>

                                    </td>
                        <td>
                          <?php if (!empty($course['semester_name'])): ?>

                            <?= htmlspecialchars(
                             $course['academic_year'] . ' - ' .
                              $course['semester_name'],
                               ENT_QUOTES,
                                   'UTF-8'
                       ) ?>

                        <?php else: ?>

                             Not assigned

                            <?php endif; ?>
                      </td>

                                    <td>

                                        <?= (int)$course['credit_hour'] ?>

                                    </td>


                                    <td>

                                        <?= $capacity ?>

                                    </td>


                                    <td>

                                        <?= $registered ?>

                                    </td>


                                    <!-- AVAILABLE SEATS -->

                                    <td>

                                        <span class="status <?= $isFull ? 'full' : 'available' ?>">

                                            <?= $available ?>

                                        </span>

                                    </td>


                                    <!-- REGISTRATION ACTION -->

                                    <td>


                                        <?php if ($isRegistered): ?>


                                            <span class="status registered">

                                                Registered

                                            </span>


                                        <?php elseif ($isFull): ?>

                           <span class="status full">
                                 Full
                                      </span>

                      <?php elseif ($course['registration_status'] !== 'open'): ?>

                        <span class="status full">
                          Registration Closed
                              </span>

                               <?php else: ?>

                                            <form method="POST"
                                                  action="register_course.php">


                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= escape($_SESSION['csrf_token']) ?>"
                                                >


                                                <input
                                                    type="hidden"
                                                    name="course_id"
                                                    value="<?= (int)$course['id'] ?>"
                                                >


                                                <button
                                                    type="submit"
                                                    class="register-button"
                                                >

                                                    Register

                                                </button>


                                            </form>


                                        <?php endif; ?>


                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        </tbody>


                    </table>


                </div>


            <?php else: ?>


                <p class="empty-message">

                    No courses found. Try another search.

                </p>


            <?php endif; ?>


        </section>


    </main>


</div>


</body>

</html>
