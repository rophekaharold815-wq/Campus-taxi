<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, POST"); // Accepts PUT or POST requests

require_once 'db.php';

// Allow either PUT or POST for flexibility with frontend fetch clients
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

// Validation
if (empty($data['booking_id']) || empty($data['driver_id']) || empty($data['action'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing parameters: booking_id, driver_id, and action are required."]);
    exit;
}

$booking_id = intval($data['booking_id']);
$driver_id  = intval($data['driver_id']);
$action     = trim($data['action']); // Allowed actions: 'accept' or 'complete'

try {
    // 1. Verify that this user is actually a registered driver
    $driverCheck = $pdo->prepare("SELECT role FROM users WHERE id = :id");
    $driverCheck->execute(['id' => $driver_id]);
    $driver = $driverCheck->fetch(PDO::FETCH_ASSOC);

    if (!$driver || $driver['role'] !== 'driver') {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Unauthorized access. Only active drivers can update ride lifecycles."]);
        exit;
    }

    // 2. Fetch the current state of the ride request
    $bookingStmt = $pdo->prepare("SELECT status, driver_id FROM bookings WHERE id = :id");
    $bookingStmt->execute(['id' => $booking_id]);
    $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Ride request record not found."]);
        exit;
    }

    // 3. Process the state transition action safely
    if ($action === 'accept') {
        // Double-booking protection: Ensure the ride is still unassigned
        if ($booking['status'] !== 'pending') {
            http_response_code(409); // Conflict
            echo json_encode(["status" => "error", "message" => "Too late! This ride has already been claimed by another driver."]);
            exit;
        }

        // Assign the driver and advance status to 'accepted'
        $update = $pdo->prepare("UPDATE bookings SET driver_id = :driver_id, status = 'accepted' WHERE id = :id");
        $update->execute(['driver_id' => $driver_id, 'id' => $booking_id]);

        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Ride accepted successfully. Drive safe!"]);
        exit;

    } elseif ($action === 'complete') {
        // Security check: Only the driver assigned to this ride can complete it
        if ($booking['status'] !== 'accepted') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "This ride cannot be completed because it isn't currently active."]);
            exit;
        }
        if (intval($booking['driver_id']) !== $driver_id) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Action denied. You are not the driver assigned to this trip."]);
            exit;
        }

        // Advance status to 'completed'
        $update = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = :id");
        $update->execute(['id' => $booking_id]);

        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Ride marked as completed. Booking closed."]);
        exit;

    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid action specified. Choose 'accept' or 'complete'."]);
        exit;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>