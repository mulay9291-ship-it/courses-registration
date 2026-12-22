
<?php

require_once __DIR__ . "/../auth/student_guard.php";
require_once __DIR__ . "/../config/database.php";

// ========================================
// 1. GET LOGGED-IN STUDENT
// ========================================

$user_id = (int)$_SESSION['user_id'];

$success = "";
$error = "";

// Generate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// ========================================
// 2. ESCAPE OUTPUT
// ========================================

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars(
            (string)($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


// Count characters correctly when mbstring is available
function profileLength($value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}


// ========================================
// 3. GET STUDENT INFORMATION
// ========================================

$stmt = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.password,
        u.department_id,
        d.department_name
    FROM users u
    LEFT JOIN departments d
        ON u.department_id = d.id
    WHERE u.id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Student account not found.");
}


// Default form values
$form_full_name = $student['full_name'];
$form_email = $student['email'];


// ========================================
// 4. PROCESS PROFILE UPDATE
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !is_string($submittedToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        // Get submitted information
        $full_name = $_POST['full_name'] ?? '';
        $email = $_POST['email'] ?? '';

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';


        // Ensure all submitted values are strings
        if (
            !is_string($full_name) ||
            !is_string($email) ||
            !is_string($current_password) ||
            !is_string($new_password) ||
            !is_string($confirm_password)
        ) {

            $error = "Invalid profile information.";

        } else {

            // Remove unnecessary spaces
            $full_name = trim($full_name);
            $email = trim($email);

            // Preserve submitted values if validation fails
            $form_full_name = $full_name;
            $form_email = $email;


            // ========================================
            // 5. VALIDATE PERSONAL INFORMATION
            // ========================================

            if (
                $full_name === '' ||
                profileLength($full_name) < 3 ||
                profileLength($full_name) > 100
            ) {

                $error = "Full name must contain between 3 and 100 characters.";

            } elseif (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 254
            ) {

                $error = "Please enter a valid email address.";

            } else {


                // ========================================
                // 6. CHECK DUPLICATE EMAIL
                // ========================================

                $emailCheck = $conn->prepare("
                    SELECT id
                    FROM users
                    WHERE email = ?
                      AND id != ?
                    LIMIT 1
                ");

                $emailCheck->execute([
                    $email,
                    $user_id
                ]);

                if ($emailCheck->fetch()) {

                    $error = "This email address is already registered.";

                } else {


                    // ========================================
                    // 7. VALIDATE PASSWORD CHANGE
                    // ========================================

                    $passwordChangeRequested = (
                        $current_password !== '' ||
                        $new_password !== '' ||
                        $confirm_password !== ''
                    );

                    if ($passwordChangeRequested) {

                        if (
                            !password_verify(
                                $current_password,
                                $student['password']
                            )
                        ) {

                            $error = "Your current password is incorrect.";

                        } elseif (strlen($new_password) < 8) {

                            $error = "New password must contain at least 8 characters.";

                        } elseif (
                            $new_password !== $confirm_password
                        ) {

                            $error = "New passwords do not match.";

                        }
                    }


                    // ========================================
                    // 8. UPDATE PROFILE
                    // ========================================

                    if ($error === '') {

                        try {

                            if ($passwordChangeRequested) {

                                // Hash new password
                                $hashed_password = password_hash(
                                    $new_password,
                                    PASSWORD_DEFAULT
                                );

                                // Update profile and password
                                $update = $conn->prepare("
                                    UPDATE users
                                    SET
                                        full_name = ?,
                                        email = ?,
                                        password = ?
                                    WHERE id = ?
                                ");

                                $update->execute([
                                    $full_name,
                                    $email,
                                    $hashed_password,
                                    $user_id
                                ]);

                            } else {

                                // Update name and email only
                                $update = $conn->prepare("
                                    UPDATE users
                                    SET
                                        full_name = ?,
                                        email = ?
                                    WHERE id = ?
                                ");

                                $update->execute([
                                    $full_name,
                                    $email,
                                    $user_id
                                ]);

                            }


                            // ========================================
                            // 9. UPDATE SESSION INFORMATION
                            // ========================================

                            $_SESSION['full_name'] = $full_name;
                            $_SESSION['email'] = $email;

                            // Generate a fresh CSRF token
                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                            // Update the local token variable
                            $sessionToken = $_SESSION['csrf_token'];

                            // ========================================
                            // 10. REFRESH STUDENT INFORMATION
                            // ========================================

                            $stmt->execute([$user_id]);

                            $student = $stmt->fetch(PDO::FETCH_ASSOC);

                            $form_full_name = $student['full_name'];
                            $form_email = $student['email'];

                            $success =
                                "Your profile has been updated successfully.";

                        } catch (PDOException $e) {

                            error_log($e->getMessage());

                            if ($e->getCode() === '23000') {

                                $error =
                                    "This email address is already registered.";

                            } else {

                                $error =
                                    "Unable to update your profile. Please try again.";

                            }
                        }
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Profile - CRMS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

    <style>

        .profile-container {
            max-width: 850px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .profile-container h2 {
            color: #1e3a8a;
            margin-bottom: 20px;
        }

        .profile-container h3 {
            margin-top: 20px;
            color: #334155;
        }

        .profile-container label {
            display: block;
            margin: 16px 0 7px;
            font-weight: bold;
            color: #334155;
        }

        .profile-container input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .profile-container input:focus {
            outline: none;
            border-color: #2563eb;
        }

        .profile-container button {
            margin-top: 25px;
            padding: 13px 22px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        .profile-container button:hover {
            background: #1e40af;
        }

        .profile-message {
            padding: 13px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .profile-info {
            background: #eff6ff;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .profile-info p {
            margin: 7px 0;
        }

        .profile-container hr {
            margin: 25px 0;
            border: none;
            border-top: 1px solid #e2e8f0;
        }

        .profile-note {
            color: #64748b;
            margin-top: 10px;
            font-size: 14px;
        }

        .profile-back {
            margin-top: 20px;
        }

        @media (max-width: 600px) {

            .profile-container {
                margin: 15px;
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<div class="profile-container">

    <h2>My Student Profile</h2>


    <!-- SUCCESS MESSAGE -->

    <?php if ($success): ?>

        <div class="profile-message success">
            <?= e($success) ?>
        </div>

    <?php endif; ?>


    <!-- ERROR MESSAGE -->

    <?php if ($error): ?>

        <div class="profile-message error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- STUDENT INFORMATION -->

    <div class="profile-info">

        <p>
            <strong>Student ID:</strong>
            <?= (int)$student['id'] ?>
        </p>

        <p>
            <strong>Department:</strong>
            <?= e($student['department_name'] ?? 'Not assigned') ?>
        </p>

    </div>


    <!-- PROFILE UPDATE FORM -->

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['csrf_token']) ?>"
        >


        <!-- PERSONAL INFORMATION -->

        <h3>Personal Information</h3>

        <label for="full_name">
            Full Name
        </label>

        <input
            type="text"
            id="full_name"
            name="full_name"
            value="<?= e($form_full_name) ?>"
            required
            minlength="3"
            maxlength="100"
        >


        <label for="email">
            Email Address
        </label>

        <input
            type="email"
            id="email"
            name="email"
            value="<?= e($form_email) ?>"
            required
            maxlength="254"
        >


        <hr>


        <!-- PASSWORD CHANGE -->

        <h3>Change Password</h3>

        <p class="profile-note">
            Leave all password fields empty if you do not want
            to change your password.
        </p>


        <label for="current_password">
            Current Password
        </label>

        <input
            type="password"
            id="current_password"
            name="current_password"
            autocomplete="current-password"
        >


        <label for="new_password">
            New Password
        </label>

        <input
            type="password"
            id="new_password"
            name="new_password"
            minlength="8"
            autocomplete="new-password"
        >


        <label for="confirm_password">
            Confirm New Password
        </label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            autocomplete="new-password"
        >


        <!-- SAVE BUTTON -->

        <button type="submit">
            Save Changes
        </button>

    </form>


    <!-- BACK TO DASHBOARD -->

    <div class="profile-back">

        <a href="dashboard.php">
            ← Back to Student Dashboard
        </a>

    </div>

</div>

</body>

</html>
