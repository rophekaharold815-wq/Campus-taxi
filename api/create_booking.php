<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

// Validation
if (empty($data['rider_id']) || empty($data['pickup_location_id']) || empty($data['drop_location_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required booking details."]);
    exit;
}

$rider_id = intval($data['rider_id']);
$pickup_id = intval($data['pickup_location_id']);
$drop_id = intval($data['drop_location_id']);

// Basic logic check: Prevent booking a ride to the exact same place
if ($pickup_id === $drop_id) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Pickup and drop-off locations cannot be the same."]);
    exit;
}

try {
    // Optional: Verify that the rider actually exists and is a rider
    $userCheck = $pdo->prepare("SELECT role FROM users WHERE id = :id");
    $userCheck->execute(['id' => $rider_id]);
    $user = $userCheck->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['role'] !== 'rider') {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Unauthorized. Only registered riders can book a taxi."]);
        exit;
    }

    // Insert the booking request as 'pending'
    $stmt = $pdo->prepare("INSERT INTO bookings (rider_id, pickup_location_id, drop_location_id, status) VALUES (:rider_id, :pickup_id, :drop_id, 'pending')");
    $stmt->execute([
        'rider_id' => $rider_id,
        'pickup_id' => $pickup_id,
        'drop_id' => $drop_id
    ]);

    http_response_code(201);
    echo json_encode([
        "status" => "success",
        "message" => "Ride requested successfully!",
        "booking_id" => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>