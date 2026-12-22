
<?php

require_once __DIR__ . "/admin_guard.php";
require_once __DIR__ . "/../config/database.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$message = "";
$messageType = "success";

// Escape output safely
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars(
            (string)($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// Validate date format
function validDate($date): bool
{
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    return $dateObject &&
           $dateObject->format('Y-m-d') === $date;
}

// Validate semester information
function validateSemesterData(): array
{
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester_name = trim($_POST['semester_name'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $registration_status = $_POST['registration_status'] ?? '';

    if (
        $academic_year === '' ||
        $semester_name === '' ||
        $start_date === '' ||
        $end_date === ''
    ) {
        return [null, "All fields are required."];
    }

    if (strlen($academic_year) > 20) {
        return [null, "Academic year is too long."];
    }

    if (strlen($semester_name) > 30) {
        return [null, "Semester name is too long."];
    }

    if (!validDate($start_date) || !validDate($end_date)) {
        return [null, "Please enter valid dates."];
    }

    if ($start_date > $end_date) {
        return [null, "End date must be after start date."];
    }

    if (!in_array(
        $registration_status,
        ['open', 'closed'],
        true
    )) {
        return [null, "Invalid registration status."];
    }

    return [[
        $academic_year,
        $semester_name,
        $start_date,
        $end_date,
        $registration_status
    ], null];
}


// HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrf_token, $submittedToken)
    ) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $action = $_POST['action'] ?? '';

        try {

            // ADD SEMESTER
            if ($action === 'add') {

                [$data, $error] = validateSemesterData();

                if ($error !== null) {

                    $message = $error;
                    $messageType = "error";

                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO semesters
                        (
                            academic_year,
                            semester_name,
                            start_date,
                            end_date,
                            registration_status
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->execute($data);

                    $message = "Semester added successfully.";
                }
            }


            // UPDATE SEMESTER
            elseif ($action === 'update') {

                $semester_id = filter_var(
                    $_POST['semester_id'] ?? '',
                    FILTER_VALIDATE_INT
                );

                if (
                    $semester_id === false ||
                    $semester_id === null ||
                    $semester_id <= 0
                ) {

                    $message = "Invalid semester ID.";
                    $messageType = "error";

                } else {

                    [$data, $error] = validateSemesterData();

                    if ($error !== null) {

                        $message = $error;
                        $messageType = "error";

                    } else {

                        $check = $conn->prepare("
                            SELECT id
                            FROM semesters
                            WHERE id = ?
                        ");

                        $check->execute([$semester_id]);

                        if (!$check->fetch()) {

                            $message = "Semester not found.";
                            $messageType = "error";

                        } else {

                            $data[] = $semester_id;

                            $update = $conn->prepare("
                                UPDATE semesters
                                SET
                                    academic_year = ?,
                                    semester_name = ?,
                                    start_date = ?,
                                    end_date = ?,
                                    registration_status = ?
                                WHERE id = ?
                            ");

                            $update->execute($data);

                            $message = "Semester updated successfully.";
                        }
                    }
                }
            }


            // DELETE SEMESTER SAFELY
            elseif ($action === 'delete') {

                $semester_id = filter_var(
                    $_POST['semester_id'] ?? '',
                    FILTER_VALIDATE_INT
                );

                if (
                    $semester_id === false ||
                    $semester_id === null ||
                    $semester_id <= 0
                ) {

                    $message = "Invalid semester ID.";
                    $messageType = "error";

                } else {

                    // Check whether semester exists
                    $check = $conn->prepare("
                        SELECT id
                        FROM semesters
                        WHERE id = ?
                    ");

                    $check->execute([$semester_id]);

                    if (!$check->fetch()) {

                        $message = "Semester not found.";
                        $messageType = "error";

                    } else {

                        // Count assigned courses
                        $courseCheck = $conn->prepare("
                            SELECT COUNT(*)
                            FROM courses
                            WHERE semester_id = ?
                        ");

                        $courseCheck->execute([$semester_id]);

                        $courseCount = (int)$courseCheck->fetchColumn();

                        if ($courseCount > 0) {

                            $message =
                                "Cannot delete this semester. " .
                                $courseCount .
                                " course(s) are still assigned to it.";

                            $messageType = "error";

                        } else {

                            $delete = $conn->prepare("
                                DELETE FROM semesters
                                WHERE id = ?
                            ");

                            $delete->execute([$semester_id]);

                            $message = "Semester deleted successfully.";
                        }
                    }
                }
            }

            else {

                $message = "Invalid action.";
                $messageType = "error";

            }

        } catch (PDOException $exception) {

            if ($exception->getCode() === '23000') {

                $message =
                    "This academic year and semester name already exist.";

            } else {

                $message =
                    "A database error occurred. Please check your database settings.";
            }

            $messageType = "error";
        }
    }
}


// FETCH SEMESTERS
$stmt = $conn->query("
    SELECT
        s.*,
        (
            SELECT COUNT(*)
            FROM courses c
            WHERE c.semester_id = s.id
        ) AS course_count
    FROM semesters s
    ORDER BY s.academic_year DESC, s.start_date DESC
");

$semesters = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Academic Semesters</title>

<link rel="stylesheet"
      href="../assets/css/dashboard.css">

<style>

.semester-container {
    padding: 25px;
}

.form-card,
.semester-card {
    background: white;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-group input,
.form-group select {
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    padding: 10px 16px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 12px;
}

.add-button,
.update-button {
    background: #198754;
    color: white;
}

.delete-button {
    background: #dc3545;
    color: white;
}

.message {
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.success {
    background: #d1e7dd;
    color: #0f5132;
}

.error {
    background: #f8d7da;
    color: #842029;
}

.semester-card h3 {
    margin-top: 0;
}

.semester-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.semester-details {
    margin-bottom: 15px;
    color: #555;
}

@media (max-width: 600px) {
    .semester-container {
        padding: 12px;
    }
}

</style>

</head>

<body>

<div class="semester-container">

    <h2>Academic Semester Management</h2>

    <p>Add, update and manage academic semesters.</p>


    <?php if ($message !== ''): ?>

        <div class="message <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <!-- ADD NEW SEMESTER -->

    <div class="form-card">

        <h3>Add New Semester</h3>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrf_token) ?>">

            <input type="hidden"
                   name="action"
                   value="add">

            <div class="form-grid">

                <div class="form-group">

                    <label>Academic Year</label>

                    <input
                        type="text"
                        name="academic_year"
                        placeholder="2026/2027"
                        maxlength="20"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Semester Name</label>

                    <input
                        type="text"
                        name="semester_name"
                        placeholder="Semester 1"
                        maxlength="30"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Start Date</label>

                    <input
                        type="date"
                        name="start_date"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>End Date</label>

                    <input
                        type="date"
                        name="end_date"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Registration Status</label>

                    <select name="registration_status" required>

                        <option value="closed">Closed</option>

                        <option value="open">Open</option>

                    </select>

                </div>

            </div>

            <button type="submit" class="add-button">
                Add Semester
            </button>

        </form>

    </div>


    <!-- DISPLAY AND EDIT SEMESTERS -->

    <h3>Existing Semesters</h3>

    <?php if (count($semesters) > 0): ?>

        <?php foreach ($semesters as $semester): ?>

            <div class="semester-card">

                <h3>
                    <?= e($semester['academic_year']) ?>
                    -
                    <?= e($semester['semester_name']) ?>
                </h3>

                <div class="semester-details">

                    <p>
                        Assigned Courses:
                        <strong>
                            <?= (int)$semester['course_count'] ?>
                        </strong>
                    </p>

                </div>


                <!-- EDIT FORM -->

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrf_token) ?>">

                    <input type="hidden"
                           name="action"
                           value="update">

                    <input type="hidden"
                           name="semester_id"
                           value="<?= (int)$semester['id'] ?>">

                    <div class="form-grid">

                        <div class="form-group">

                            <label>Academic Year</label>

                            <input
                                type="text"
                                name="academic_year"
                                value="<?= e($semester['academic_year']) ?>"
                                maxlength="20"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>Semester Name</label>

                            <input
                                type="text"
                                name="semester_name"
                                value="<?= e($semester['semester_name']) ?>"
                                maxlength="30"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>Start Date</label>

                            <input
                                type="date"
                                name="start_date"
                                value="<?= e($semester['start_date']) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>End Date</label>

                            <input
                                type="date"
                                name="end_date"
                                value="<?= e($semester['end_date']) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>Registration Status</label>

                            <select name="registration_status" required>

                                <option
                                    value="open"
                                    <?= $semester['registration_status'] === 'open'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Open
                                </option>

                                <option
                                    value="closed"
                                    <?= $semester['registration_status'] === 'closed'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Closed
                                </option>

                            </select>

                        </div>

                    </div>

                    <button type="submit" class="update-button">
                        Update Semester
                    </button>

                </form>


                <!-- DELETE FORM -->

                <form
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to delete this semester?');"
                >

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrf_token) ?>">

                    <input type="hidden"
                           name="action"
                           value="delete">

                    <input type="hidden"
                           name="semester_id"
                           value="<?= (int)$semester['id'] ?>">

                    <button type="submit" class="delete-button">
                        Delete Semester
                    </button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No semesters have been added yet.</p>

    <?php endif; ?>


    <p>
        <a href="dashboard.php">
            Back to Admin Dashboard
        </a>
    </p>

</div>

</body>
</html>
