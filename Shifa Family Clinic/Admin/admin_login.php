
<?php

session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once "../config/db.php";

$error = "";
$success = false;

// CSRF token
if (empty($_SESSION["admin_login_token"])) {
    $_SESSION["admin_login_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    // Verify CSRF token
    if (!hash_equals($_SESSION["admin_login_token"], $token)) {
        $error = "Invalid request. Please refresh the page.";
    }
    elseif ($email === "" || $password === "") {
        $error = "Please fill all fields.";
    }
    else {

        // Find admin account only
        $stmt = $conn->prepare(
            "SELECT id, name, email, password, role,
                    failed_attempts, lock_until
             FROM users
             WHERE email = ? AND role = 'admin'"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $admin = $result->fetch_assoc();

            // Check account lock
            if ($admin["lock_until"] !== null) {

                $lockCheck = $conn->prepare(
                    "SELECT lock_until > NOW() AS is_locked
                     FROM users WHERE id = ?"
                );

                $lockCheck->bind_param("i", $admin["id"]);
                $lockCheck->execute();

                $lockData = $lockCheck->get_result()->fetch_assoc();
                $lockCheck->close();

                if ((int)$lockData["is_locked"] === 1) {

                    $error = "Account locked. Try again after 15 minutes.";

                } else {

                    // Reset expired lock
                    $reset = $conn->prepare(
                        "UPDATE users
                         SET failed_attempts = 0,
                             lock_until = NULL
                         WHERE id = ?"
                    );

                    $reset->bind_param("i", $admin["id"]);
                    $reset->execute();
                    $reset->close();

                    $admin["failed_attempts"] = 0;
                }
            }

            // Verify password if account is not locked
            if ($error === "" && password_verify($password, $admin["password"])) {

                // Reset failed attempts
                $reset = $conn->prepare(
                    "UPDATE users
                     SET failed_attempts = 0,
                         lock_until = NULL
                     WHERE id = ?"
                );

                $reset->bind_param("i", $admin["id"]);
                $reset->execute();
                $reset->close();

                // Regenerate session ID
                session_regenerate_id(true);

                // Admin session
                $_SESSION["user_id"] = $admin["id"];
                $_SESSION["name"] = $admin["name"];
                $_SESSION["email"] = $admin["email"];
                $_SESSION["role"] = "admin";

                // Renew CSRF token
                $_SESSION["admin_login_token"] = bin2hex(random_bytes(32));

                // Show success popup
                $success = true;

            }
            elseif ($error === "") {

                // Increase failed attempts
                $attempts = (int)$admin["failed_attempts"] + 1;

                if ($attempts >= 5) {

                    $lock = $conn->prepare(
                        "UPDATE users
                         SET failed_attempts = 5,
                             lock_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                         WHERE id = ?"
                    );

                    $lock->bind_param("i", $admin["id"]);
                    $lock->execute();
                    $lock->close();

                    $error = "5 incorrect attempts. Account locked for 15 minutes.";

                } else {

                    $update = $conn->prepare(
                        "UPDATE users
                         SET failed_attempts = ?
                         WHERE id = ?"
                    );

                    $update->bind_param("ii", $attempts, $admin["id"]);
                    $update->execute();
                    $update->close();

                    $error = "Incorrect email or password. " .
                              (5 - $attempts) . " attempts remaining.";
                }
            }

        } else {

            $error = "Incorrect email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Shifa Family Clinic</title>

    <link rel="icon" href="../favicon.png" type="image/png">
    <link rel="stylesheet" href="admin_login.css">
</head>

<body>

    <div class="login-container">

        <div class="login-card">

            <div class="logo">
                <div class="logo-icon">✚</div>

                <div>
                    <h2>Shifa</h2>
                    <span>FAMILY CLINIC</span>
                </div>
            </div>

            <h1>Admin Login</h1>

            <p class="subtitle">
                Secure administrator access.
            </p>

            <?php if ($error !== ""): ?>

                <div class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["admin_login_token"], ENT_QUOTES, "UTF-8") ?>">

                <label>Email Address</label>

                <input type="email"
                       name="email"
                       placeholder="Enter admin email"
                       autocomplete="username"
                       required>

                <label>Password</label>

                <input type="password"
                       name="password"
                       placeholder="Enter admin password"
                       autocomplete="current-password"
                       required>

                <button type="submit">
                    Admin Login →
                </button>

            </form>

            <a href="../loginpage/login.html" class="back-link">
                ← Back to Patient / Doctor Login
            </a>

            <a href="../index.html" class="home-link">
                ← Back to Home
            </a>

        </div>

    </div>


    <!-- SUCCESS POPUP -->

    <?php if ($success): ?>

        <div class="success-overlay" id="successOverlay">

            <div class="success-popup" role="dialog"
                 aria-modal="true" aria-labelledby="successTitle">

                <div class="success-icon">✓</div>

                <h2 id="successTitle">Login Successful!</h2>

                <p>
                    Welcome back, Admin! You have successfully logged in.
                </p>

                <button type="button" id="successContinue">
                    Continue to Dashboard →
                </button>

            </div>

        </div>

    <?php endif; ?>


    <!-- SUCCESS POPUP SCRIPT -->

    <?php if ($success): ?>

        <script>
            const successContinue = document.getElementById("successContinue");

            // Focus the Continue button when popup opens
            successContinue.focus();

            // Continue button action
            successContinue.addEventListener("click", function () {
                window.location.href = "dashboard.php";
            });

            // Press Enter to continue
            document.addEventListener("keydown", function (e) {

                if (e.key === "Enter") {
                    e.preventDefault();
                    successContinue.click();
                }

            });
        </script>

    <?php endif; ?>

</body>

</html>
