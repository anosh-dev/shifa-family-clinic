
<?php

require __DIR__ . "/../config/db.php";

date_default_timezone_set("Asia/Karachi");

header("Content-Type: application/json");


// ---------- Error Handling ----------

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Always answer with JSON, even if something unexpected goes wrong
set_exception_handler(function ($e) {

    error_log("book_appointment.php: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not save appointment. Please try again."
    ]);

    exit;
});


$uid = require_patient();


// ---------- Helper Function ----------

function fail($msg)
{
    echo json_encode([
        "success" => false,
        "message" => $msg
    ]);

    exit;
}


// ---------- Request Validation ----------

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    fail("Invalid request.");
}


// ---------- Get Form Data ----------

$in = json_decode(file_get_contents("php://input"), true) ?: [];

$name   = trim($in["name"] ?? "");
$phone  = trim($in["phone"] ?? "");
$date   = trim($in["date"] ?? "");
$time   = trim($in["time"] ?? "");
$reason = trim($in["reason"] ?? "");


// ---------- Allowed Appointment Times ----------

$allowedTimes = [
    "09:00 AM",
    "10:00 AM",
    "11:00 AM",
    "12:00 PM",
    "02:00 PM",
    "03:00 PM",
    "04:00 PM",
    "05:00 PM",
    "06:00 PM",
    "07:00 PM"
];


// ---------- Required Fields Validation ----------

if (
    $name === "" ||
    $phone === "" ||
    $date === "" ||
    $time === "" ||
    $reason === ""
) {

    fail("Please fill in all fields.");

}


// ---------- Length Validation ----------

if (mb_strlen($name) > 100 || mb_strlen($reason) > 1000) {

    fail("Text is too long.");

}


// ---------- Phone Validation ----------

if (!preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) {

    fail("Enter a valid phone number.");

}


// ---------- Time Validation ----------

if (!in_array($time, $allowedTimes, true)) {

    fail("Invalid time slot.");

}


// ---------- Date Validation ----------

$d = DateTime::createFromFormat("Y-m-d", $date);

if (!$d || $d->format("Y-m-d") !== $date) {

    fail("Invalid date.");

}

if ($date < date("Y-m-d")) {

    fail("Date cannot be in the past.");

}


// ---------- Today's Time Validation ----------

// The chosen time must still be in the future
if ($date === date("Y-m-d")) {

    $slot = DateTime::createFromFormat("Y-m-d h:i A", "$date $time");

    if ($slot && $slot <= new DateTime()) {

        fail("That time has already passed today. Please choose a later time.");

    }

}


// ---------- Get Patient Email ----------

// Email always comes from the database, never from the browser

$stmt = $conn->prepare(
    "SELECT email FROM users WHERE id = ?"
);

$stmt->bind_param("i", $uid);

$stmt->execute();

$u = $stmt->get_result()->fetch_assoc();

$stmt->close();


if (!$u) {

    fail("User not found.");

}

$email = $u["email"];


// ---------- Check Appointment Availability ----------

// Slot already taken (pending/accepted)?

$stmt = $conn->prepare(
    "SELECT id FROM appointments
     WHERE appointment_date = ?
     AND appointment_time = ?
     AND status <> 'rejected'
     LIMIT 1"
);

$stmt->bind_param("ss", $date, $time);

$stmt->execute();

$stmt->store_result();

$taken = $stmt->num_rows > 0;

$stmt->close();


if ($taken) {

    fail("That time slot is already booked. Please choose another.");

}


// ---------- Save Appointment ----------

// Status is set explicitly so it never depends on the table default

$status = "pending";

$stmt = $conn->prepare(
    "INSERT INTO appointments (
        patient_id,
        patient_name,
        patient_email,
        patient_phone,
        appointment_date,
        appointment_time,
        reason,
        status
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "isssssss",
    $uid,
    $name,
    $email,
    $phone,
    $date,
    $time,
    $reason,
    $status
);

$stmt->execute();

$stmt->close();


// ---------- Success Response ----------

echo json_encode([
    "success" => true,
    "message" => "Appointment requested! Status: Pending."
]);

?>
