<?php

require __DIR__ . "/../config/db.php";

date_default_timezone_set("Asia/Karachi");

header("Content-Type: application/json");

// ---------- Error Handling ----------

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($e) {

    error_log("dr_get_appointments.php: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load appointments."
    ]);

    exit;
});

$uid = require_doctor();

// ---------- Fetch Doctor Information ----------

$stmt = $conn->prepare(
    "SELECT name, email FROM users WHERE id = ? AND role = 'doctor'"
);

$stmt->bind_param("i", $uid);

$stmt->execute();

$u = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$u) {

    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Doctor not found."
    ]);

    exit;
}

$name  = $u["name"];
$email = $u["email"];

// ---------- Fetch Only This Doctor's Appointments ----------

$stmt = $conn->prepare(
    "SELECT id, patient_name, patient_email, patient_phone,
            appointment_date, appointment_time, reason,
            status, clinic_message
     FROM appointments
     WHERE doctor_id = ?
     ORDER BY appointment_date ASC,
              STR_TO_DATE(appointment_time, '%h:%i %p') ASC"
);

$stmt->bind_param("i", $uid);

$stmt->execute();

$res = $stmt->get_result();

$rows = $res->fetch_all(MYSQLI_ASSOC);

$stmt->close();

// ---------- JSON Response ----------

echo json_encode([
    "success" => true,
    "user" => [
        "name" => $name,
        "email" => $email
    ],
    "appointments" => $rows
]);

?>