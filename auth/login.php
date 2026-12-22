
<?php
require_once __DIR__ . "/../includes/security_headers.php";
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/session.php";

require_once __DIR__ . "/../config/database.php";

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../student/dashboard.php");
    }
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid form submission. Please try again.";

    } else {

        $email = trim($_POST['email'] ?? "");
        $password = $_POST['password'] ?? "";

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === ""
        ) {

            $message = "Please enter a valid email and password.";

        } else {

            // Find user by email
            $sql = "SELECT * FROM users WHERE email = ? LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->execute([$email]);

            $user = $stmt->fetch();

            // Verify password
            if ($user && password_verify($password, $user['password'])) {

                // Prevent session fixation
                session_regenerate_id(true);

                // Store user information in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Generate a new CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect according to role
                if ($user['role'] === 'admin') {

                    header("Location: ../admin/dashboard.php");

                } else {

                    header("Location: ../student/dashboard.php");

                }

                exit;

            } else {

                $message = "Incorrect email or password.";

            }
        }
    }
}

$safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

$registered = isset($_GET['registered']) &&
              $_GET['registered'] === '1';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Login</title>

    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <h1>Welcome Back</h1>

        <p class="subtitle">
            Login to your university account
        </p>

        <?php if ($registered): ?>

            <div class="success-message">
                Account created successfully. Please log in.
            </div>

        <?php endif; ?>

        <?php if ($message !== ""): ?>

            <div class="error-message">
                <?= $safeMessage ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">
                Login
            </button>

        </form>

        <p class="auth-link">

            Don't have an account?

            <a href="register.php">
                Register here
            </a>

        </p>

    </div>

</div>

</body>
</html>
