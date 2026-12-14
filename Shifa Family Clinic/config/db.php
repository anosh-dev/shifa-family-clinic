
<?php

// ---------- Database Connection ----------

$conn = new mysqli(
    "localhost",
    "YOUR_DATABASE_USERNAME",
    "YOUR_DATABASE_PASSWORD",
    "YOUR_DATABASE_NAME"
);


if ($conn->connect_error) {

    die("Connection Failed: " . $conn->connect_error);

}


// ---------- Patient Authentication ----------

// Allow only a logged-in patient
function require_patient()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "patient") {

        http_response_code(401);

        header("Content-Type: application/json");

        echo json_encode([
            "success" => false,
            "message" => "Please log in again."
        ]);

        exit;
    }

    return (int) $_SESSION["user_id"];
}


// ---------- Doctor Authentication ----------

function require_doctor()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $allowed = ["doctor"];

    if (
        !isset($_SESSION["user_id"]) ||
        !in_array(($_SESSION["role"] ?? ""), $allowed, true)
    ) {

        http_response_code(401);

        header("Content-Type: application/json");

        echo json_encode([
            "success" => false,
            "message" => "Please log in again."
        ]);

        exit;
    }

    return (int) $_SESSION["user_id"];
}

?>
