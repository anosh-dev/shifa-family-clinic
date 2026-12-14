
<?php

require_once "../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Popup response page
function showMessage($message, $type = "error", $success = false) {

    $message = htmlspecialchars($message, ENT_QUOTES, "UTF-8");

    if ($success) {
        $title = "Registration Successful!";
        $icon = "✓";
        $buttonText = "Go to Login";
        $buttonLink = "../loginpage/login.html";
    }
    else {
        $title = "Registration Failed";
        $icon = "✕";
        $buttonText = "Back to Registration";
        $buttonLink = "register.html";
    }

    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . $title . ' | Shifa Family Clinic</title>
        <link rel="icon" type="image/png" href="../favicon.png">
        <link rel="stylesheet" href="register.css">
    </head>
    <body>

        <div class="register-container">
            <div class="register-card">

                <div class="logo">
                    <div class="logo-icon">✚</div>
                    <div>
                        <h2>Shifa</h2>
                        <span>FAMILY CLINIC</span>
                    </div>
                </div>

                <h1>' . $title . '</h1>
                <p class="subtitle">' . $message . '</p>

                <a href="' . $buttonLink . '" class="back-home">
                    ' . $buttonText . '
                </a>

            </div>
        </div>

        <div class="alert-popup show ' . $type . '">
            <div class="alert-box">

                <div class="alert-icon">' . $icon . '</div>

                <h3>' . $title . '</h3>

                <p>' . $message . '</p>

                <a href="' . $buttonLink . '">
                    <button type="button">' . $buttonText . '</button>
                </a>

            </div>
        </div>

    </body>
    </html>';

    exit;
}

// POST request only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    showMessage("Invalid request.", "error");
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirmPassword"] ?? "";
$role = $_POST["role"] ?? "";

// Empty fields
if (
    $name === "" || $email === "" || $phone === "" ||
    $password === "" || $confirmPassword === "" || $role === ""
) {
    showMessage("Please fill all fields.", "warning");
}

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    showMessage("Please enter a valid email address.", "warning");
}

// Phone validation
if (!preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) {
    showMessage("Please enter a valid phone number.", "warning");
}

// Password length
if (strlen($password) < 8) {
    showMessage("Password must contain at least 8 characters.", "warning");
}

// Password matching
if ($password !== $confirmPassword) {
    showMessage("Passwords do not match.", "warning");
}

// Patient-only registration
if ($role !== "patient") {
    showMessage("Invalid registration role.", "warning");
}

// Check existing email
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    $conn->close();

    showMessage("This email is already registered. Please use another email or log in.", "warning");
}

$check->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert patient
$stmt = $conn->prepare(
    "INSERT INTO users (name, email, phone, password, role)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "sssss",
    $name,
    $email,
    $phone,
    $hashedPassword,
    $role
);

if ($stmt->execute()) {

    $stmt->close();
    $conn->close();

    showMessage(
        "Your account has been created successfully. You can now log in to Shifa Family Clinic.",
        "success",
        true
    );

} else {

    $stmt->close();
    $conn->close();

    showMessage("Registration could not be completed. Please try again.", "error");
}

?>
