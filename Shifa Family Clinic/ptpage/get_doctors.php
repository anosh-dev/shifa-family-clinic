
<?php
require __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $stmt = $conn->prepare(
        "SELECT id, name
         FROM users
         WHERE role = 'doctor'
         ORDER BY name"
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $doctors = [];

    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "doctors" => $doctors
    ]);

} catch (Exception $e) {

    error_log("get_doctors.php: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load doctors."
    ]);
}
?>
