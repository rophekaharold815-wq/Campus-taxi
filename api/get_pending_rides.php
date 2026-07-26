<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db.php';

if ($_SERVER['SERVER_PROTOCOL'] && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

try {
    // SQL query to pull pending bookings and fetch corresponding rider and location names
    $sql = "SELECT 
                b.id AS booking_id,
                b.status,
                b.created_at,
                u.name AS rider_name,
                p.landmark_name AS pickup_location,
                d.landmark_name AS drop_location
            FROM bookings b
            JOIN users u ON b.rider_id = u.id
            JOIN locations p ON b.pickup_location_id = p.id
            JOIN locations d ON b.drop_location_id = d.id
            WHERE b.status = 'pending'
            ORDER BY b.created_at DESC";

    $stmt = $pdo->query($sql);
    $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "count" => count($rides),
        "rides" => $rides
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>