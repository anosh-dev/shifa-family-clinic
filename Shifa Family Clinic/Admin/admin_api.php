
<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_start();

header("Content-Type: application/json");


// ---------- Admin Security Check ----------

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);

    exit;
}


require_once "../config/db.php";


// ---------- Helper Functions ----------

function getCount($conn, $sql)
{
    $result = $conn->query($sql);

    return (int) $result->fetch_assoc()["total"];
}


function getRows($conn, $sql)
{
    $result = $conn->query($sql);

    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}


// ---------- Dashboard Data (GET) ----------

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $data = [
        "success" => true,
        "doctors_count" => 0,
        "patients_count" => 0,
        "appointments_count" => 0,
        "pending_count" => 0,
        "doctors" => [],
        "patients" => [],
        "appointments" => [],
        "recent" => [],
        "appointments_error" => null
    ];


    // ---------- Doctors and Patients ----------

    try {

        $data["doctors_count"] = getCount(
            $conn,
            "SELECT COUNT(*) AS total
             FROM users
             WHERE role = 'doctor'"
        );


        $data["patients_count"] = getCount(
            $conn,
            "SELECT COUNT(*) AS total
             FROM users
             WHERE role = 'patient'"
        );


        $data["doctors"] = getRows(
            $conn,
            "SELECT id, name, email, phone
             FROM users
             WHERE role = 'doctor'
             ORDER BY id DESC"
        );


        $data["patients"] = getRows(
            $conn,
            "SELECT id, name, email, phone
             FROM users
             WHERE role = 'patient'
             ORDER BY id DESC"
        );

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to load users."
        ]);

        exit;
    }


    // ---------- Appointments ----------

    try {

        $data["appointments_count"] = getCount(
            $conn,
            "SELECT COUNT(*) AS total
             FROM appointments"
        );


        $data["pending_count"] = getCount(
            $conn,
            "SELECT COUNT(*) AS total
             FROM appointments
             WHERE status = 'pending'"
        );


        $data["appointments"] = getRows(
            $conn,
            "SELECT
                a.id,
                a.patient_name,
                a.patient_email,
                a.patient_phone,
                a.appointment_date,
                a.appointment_time,
                a.reason,
                a.status,
                a.clinic_message,
                a.created_at,
                a.doctor_id,
                d.name AS doctor_name

             FROM appointments a

             LEFT JOIN users d
             ON a.doctor_id = d.id

             ORDER BY a.id DESC"
        );


        $data["recent"] = getRows(
            $conn,
            "SELECT
                a.id,
                a.patient_name,
                a.patient_email,
                a.patient_phone,
                a.appointment_date,
                a.appointment_time,
                a.reason,
                a.status,
                a.clinic_message,
                a.created_at,
                a.doctor_id,
                d.name AS doctor_name

             FROM appointments a

             LEFT JOIN users d
             ON a.doctor_id = d.id

             ORDER BY a.id DESC

             LIMIT 5"
        );

    } catch (Throwable $e) {

        $data["appointments_error"] =
            "Unable to load appointments.";
    }


    echo json_encode($data);

    exit;
}


// ---------- Only POST Requests Allowed ----------

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed."
    ]);

    exit;
}


// ---------- Action ----------

$action = $_POST["action"] ?? "";


// ---------- Delete Doctor or Patient ----------

if ($action === "delete_user") {

    $userId = intval($_POST["user_id"] ?? 0);

    $userRole = $_POST["user_role"] ?? "";


    // Validate User

    if (
        $userId <= 0 ||
        !in_array($userRole, ["doctor", "patient"], true)
    ) {

        echo json_encode([
            "success" => false,
            "message" => "Invalid user."
        ]);

        exit;
    }


    $conn->begin_transaction();

    try {

        // Find User

        $stmt = $conn->prepare(
            "SELECT id, email
             FROM users
             WHERE id = ? AND role = ?
             FOR UPDATE"
        );

        $stmt->bind_param("is", $userId, $userRole);

        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        $stmt->close();


        if (!$user) {

            throw new Exception("User not found.");
        }


        // Delete Linked Appointments

        if ($userRole === "doctor") {

            $stmt = $conn->prepare(
                "DELETE FROM appointments
                 WHERE doctor_id = ?"
            );

            $stmt->bind_param("i", $userId);

        } else {

            $email = $user["email"];

            $stmt = $conn->prepare(
                "DELETE FROM appointments
                 WHERE patient_email = ?"
            );

            $stmt->bind_param("s", $email);
        }


        $stmt->execute();

        $stmt->close();


        // Delete User Account

        $stmt = $conn->prepare(
            "DELETE FROM users
             WHERE id = ? AND role = ?"
        );

        $stmt->bind_param("is", $userId, $userRole);

        $stmt->execute();

        $stmt->close();


        // Commit Transaction

        $conn->commit();


        echo json_encode([
            "success" => true,
            "message" =>
                "User and linked appointments deleted successfully."
        ]);

    } catch (Throwable $e) {

        $conn->rollback();

        echo json_encode([
            "success" => false,
            "message" =>
                "Unable to delete user and appointments."
        ]);
    }

    exit;
}


// ---------- Add a New Doctor ----------

$name = trim($_POST["name"] ?? "");

$email = trim($_POST["email"] ?? "");

$phone = trim($_POST["phone"] ?? "");

$password = $_POST["password"] ?? "";


// ---------- Validate Fields ----------

if (
    $name === "" ||
    $email === "" ||
    $phone === "" ||
    $password === ""
) {

    echo json_encode([
        "success" => false,
        "message" => "Please fill all fields."
    ]);

    exit;
}


// ---------- Validate Email ----------

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid email address."
    ]);

    exit;
}


// ---------- Validate Password ----------

if (strlen($password) < 8) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Password must be at least 8 characters."
    ]);

    exit;
}


// ---------- Check Existing Email ----------

$check = $conn->prepare(
    "SELECT id
     FROM users
     WHERE email = ?"
);

$check->bind_param("s", $email);

$check->execute();

if ($check->get_result()->num_rows > 0) {

    $check->close();

    echo json_encode([
        "success" => false,
        "message" =>
            "This email is already registered."
    ]);

    exit;
}

$check->close();


// ---------- Hash Password ----------

$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);


// ---------- Insert Doctor ----------

$stmt = $conn->prepare(
    "INSERT INTO users
        (name, email, phone, password, role)

     VALUES
        (?, ?, ?, ?, 'doctor')"
);

$stmt->bind_param(
    "ssss",
    $name,
    $email,
    $phone,
    $hashedPassword
);

$stmt->execute();

$stmt->close();


echo json_encode([
    "success" => true,
    "message" => "Doctor added successfully."
]);

exit;

?>
