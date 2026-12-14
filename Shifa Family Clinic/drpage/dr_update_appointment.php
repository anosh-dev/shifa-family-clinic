
<?php
require __DIR__ . "/../config/db.php";

date_default_timezone_set("Asia/Karachi");
header("Content-Type: application/json");

// Always answer with JSON, even if something unexpected goes wrong
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($e) {
    error_log("dr_update_appointment.php: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not update the appointment. Please try again."
    ]);

    exit;
});

$uid = require_doctor();

function fail($msg)
{
    echo json_encode([
        "success" => false,
        "message" => $msg
    ]);

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    fail("Invalid request.");
}

$in = json_decode(file_get_contents("php://input"), true) ?: [];

$id      = (int) ($in["id"] ?? 0);
$status  = strtolower(trim($in["status"] ?? ""));
$message = trim($in["message"] ?? "");

if ($id <= 0 || !in_array($status, ["accepted", "rejected"], true)) {
    fail("Invalid request.");
}

if (mb_strlen($message) > 255) {
    fail("Message is too long (255 characters max).");
}

// Does this appointment exist?
$stmt = $conn->prepare(
    "SELECT appointment_date, appointment_time
     FROM appointments
     WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$appt = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$appt) {
    fail("Appointment not found.");
}

// A rejected slot can be booked by someone else, so make sure
// accepting it now doesn't clash with another active appointment.
if ($status === "accepted") {

    $stmt = $conn->prepare(
        "SELECT id FROM appointments
         WHERE appointment_date = ? AND appointment_time = ?
           AND status <> 'rejected' AND id <> ? LIMIT 1"
    );

    $stmt->bind_param(
        "ssi",
        $appt["appointment_date"],
        $appt["appointment_time"],
        $id
    );

    $stmt->execute();
    $stmt->store_result();

    $clash = $stmt->num_rows > 0;

    $stmt->close();

    if ($clash) {
        fail("Another appointment already holds this time slot.");
    }
}

$stmt = $conn->prepare(
    "UPDATE appointments
     SET status = ?, clinic_message = ?
     WHERE id = ?"
);

$stmt->bind_param("ssi", $status, $message, $id);
$stmt->execute();
$stmt->close();

echo json_encode([
    "success" => true,
    "message" => $status === "accepted"
        ? "Appointment accepted."
        : "Appointment rejected.",
]);
