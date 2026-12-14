
<?php

require __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

$uid = require_patient();


// ---------- Fetch Patient Information ----------

// Patient info (assumes users table has: id, name, email)

$stmt = $conn->prepare(
    "SELECT name, email FROM users WHERE id = ?"
);

$stmt->bind_param("i", $uid);

$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();


if (!$user) {

    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "User not found."
    ]);

    exit;
}


// ---------- Fetch Patient Appointments ----------

$stmt = $conn->prepare(
    "SELECT id, appointment_date, appointment_time,
            reason, status, clinic_message
     FROM appointments
     WHERE patient_id = ?
     ORDER BY appointment_date DESC, id DESC"
);

$stmt->bind_param("i", $uid);

$stmt->execute();

$appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


// ---------- JSON Response ----------

echo json_encode([
    "success" => true,
    "user" => $user,
    "appointments" => $appointments
]);

?>
