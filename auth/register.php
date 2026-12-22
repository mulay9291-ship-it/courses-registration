
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
)->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check form security token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid form submission. Please try again.";
    } else {

        $full_name = trim($_POST['full_name'] ?? "");
        $email = trim($_POST['email'] ?? "");
        $department_id = filter_var(
            $_POST['department_id'] ?? "",
            FILTER_VALIDATE_INT
        );
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        // Validate input
        if (
            $full_name === "" ||
            strlen($full_name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100 ||
            !$department_id ||
            $password === "" ||
            $confirm_password === ""
        ) {
            $message = "Please enter valid information in all fields.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } elseif (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";

        } else {

            // Check whether the department exists
            $deptCheck = $conn->prepare(
                "SELECT id FROM departments WHERE id = ?"
            );
            $deptCheck->execute([$department_id]);

            if (!$deptCheck->fetch()) {

                $message = "Please select a valid department.";

            } else {

                // Check duplicate email
                $check = $conn->prepare(
                    "SELECT id FROM users WHERE email = ?"
                );
                $check->execute([$email]);

                if ($check->fetch()) {

                    $message = "This email is already registered.";

                } else {

                    // Hash password
                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Insert student account
                    $sql = "INSERT INTO users
                            (full_name, email, password, role, department_id)
                            VALUES (?, ?, ?, 'student', ?)";

                    $stmt = $conn->prepare($sql);

                    if ($stmt->execute([
                        $full_name,
                        $email,
                        $hashed_password,
                        $department_id
                    ])) {

                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        header("Location: login.php?registered=1");
                        exit;

                    } else {

                        $message = "Registration failed. Please try again.";

                    }
                }
            }
        }
    }
}

// Escape displayed messages
$safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
    <script src="../assets/js/auth.js" defer></script>
</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <h1>Student Registration</h1>

        <p class="subtitle">
            Create your  account
        </p>

        <?php if ($message !== ""): ?>
            <div class="error-message">
                <?= $safeMessage ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="registerForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                placeholder="Enter your full name"
                maxlength="100"
                value="<?= htmlspecialchars(
                    $_POST['full_name'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                maxlength="100"
                value="<?= htmlspecialchars(
                    $_POST['email'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                required
            >

            <label>Department</label>

            <select name="department_id" required>

                <option value="">Select Department</option>

                <?php foreach ($departments as $department): ?>

                    <option
                        value="<?= $department['id'] ?>"
                        <?= (string)($_POST['department_id'] ?? '') ===
                            (string)$department['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $department['department_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Password</label>

            <input
                type="password"
                name="password"
                id="password"
                placeholder="Create a password"
                minlength="8"
                required
            >

            <label>Confirm Password</label>

            <input
                type="password"
                name="confirm_password"
                id="confirm_password"
                placeholder="Confirm your password"
                minlength="8"
                required
            >

            <button type="submit">
                Create Account
            </button>

        </form>

        <p class="auth-link">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</div>

</body>
</html>
