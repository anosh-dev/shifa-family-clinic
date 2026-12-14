<?php

header("Content-Type: application/json");

session_start();

require_once "../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Check POST request
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request!"
    ]);
    exit;
}

// Receive JSON data
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";
$role = $data["role"] ?? "";

// Check empty fields
if ($email === "" || $password === "" || $role === "") {
    echo json_encode([
        "success" => false,
        "message" => "Please fill all fields."
    ]);
    exit;
}

// Allow only patient and doctor
if (!in_array($role, ["doctor", "patient"], true)) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Admin login is not allowed here."
    ]);
    exit;
}

// Find user in database
$stmt = $conn->prepare(
    "SELECT id, name, email, password, role,
            failed_attempts, lock_until
     FROM users
     WHERE email = ? AND role = ?"
);

$stmt->bind_param("ss", $email, $role);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $user = $result->fetch_assoc();

    // Check account lock
    if ($user["lock_until"] !== null) {

        $lockCheck = $conn->prepare(
            "SELECT lock_until > NOW() AS is_locked
             FROM users
             WHERE id = ?"
        );

        $lockCheck->bind_param("i", $user["id"]);
        $lockCheck->execute();

        $lockResult = $lockCheck->get_result();
        $lockData = $lockResult->fetch_assoc();

        $lockCheck->close();

        if ((int)$lockData["is_locked"] === 1) {

            echo json_encode([
                "success" => false,
                "message" => "Too many failed attempts. Try again after 15 minutes."
            ]);

            $stmt->close();
            $conn->close();
            exit;
        }

        // Reset expired lock
        $reset = $conn->prepare(
            "UPDATE users
             SET failed_attempts = 0,
                 lock_until = NULL
             WHERE id = ?"
        );

        $reset->bind_param("i", $user["id"]);
        $reset->execute();
        $reset->close();

        $user["failed_attempts"] = 0;
    }

    // Verify password
    if (password_verify($password, $user["password"])) {

        // Reset failed attempts
        $reset = $conn->prepare(
            "UPDATE users
             SET failed_attempts = 0,
                 lock_until = NULL
             WHERE id = ?"
        );

        $reset->bind_param("i", $user["id"]);
        $reset->execute();
        $reset->close();

        // Regenerate session ID
        session_regenerate_id(true);

        // Save session
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["name"] = $user["name"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $user["role"];

        echo json_encode([
            "success" => true,
            "message" => "Login successful!",
            "role" => $user["role"]
        ]);

    } else {

        // Increase failed attempts
        $attempts = (int)$user["failed_attempts"] + 1;

        if ($attempts >= 5) {

            // Lock for 15 minutes
            $lock = $conn->prepare(
                "UPDATE users
                 SET failed_attempts = 5,
                     lock_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                 WHERE id = ?"
            );

            $lock->bind_param("i", $user["id"]);
            $lock->execute();
            $lock->close();

            echo json_encode([
                "success" => false,
                "message" => "5 incorrect attempts. Your account is locked for 15 minutes."
            ]);

        } else {

            // Save failed attempt
            $update = $conn->prepare(
                "UPDATE users
                 SET failed_attempts = ?
                 WHERE id = ?"
            );

            $update->bind_param("ii", $attempts, $user["id"]);
            $update->execute();
            $update->close();

            $remaining = 5 - $attempts;

            echo json_encode([
                "success" => false,
                "message" => "Incorrect email or password. $remaining attempts remaining."
            ]);
        }
    }

} else {

    echo json_encode([
        "success" => false,
        "message" => "Incorrect email or password."
    ]);
}

$stmt->close();
$conn->close();

?>