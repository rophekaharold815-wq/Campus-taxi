<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db.php';

if (empty($_GET['driver_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing driver_id parameter."]);
    exit;
}

$driver_id = intval($_GET['driver_id']);

try {
    // Look for a ride assigned to this driver that is currently 'accepted'
    $sql = "SELECT 
                b.id AS booking_id,
                b.status,
                u.name AS rider_name,
                p.landmark_name AS pickup_location,
                d.landmark_name AS drop_location
            FROM bookings b
            JOIN users u ON b.rider_id = u.id
            JOIN locations p ON b.pickup_location_id = p.id
            JOIN locations d ON b.drop_location_id = d.id
            WHERE b.driver_id = :driver_id AND b.status = 'accepted'
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['driver_id' => $driver_id]);
    $activeRide = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "has_active" => $activeRide ? true : false,
        "ride" => $activeRide ? $activeRide : null
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>