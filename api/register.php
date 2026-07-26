<?php
// Set headers to handle JSON input/output and cross-origin resource sharing if needed
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

// Read raw JSON data from the request body
$data = json_decode(file_get_contents("php://input"), true);

// Basic validation
if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All fields (name, email, password, role) are required."]);
    exit;
}

$name = trim($data['name']);
$email = trim($data['email']);
$password = $data['password'];
$role = $data['role'];

// Validate role restriction
if ($role !== 'rider' && $role !== 'driver') {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid role specified. Must be 'rider' or 'driver'."]);
    exit;
}

try {
    // Check if the email is already registered
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $checkStmt->execute(['email' => $email]);
    
    if ($checkStmt->rowCount() > 0) {
        http_response_code(409); // Conflict status code
        echo json_encode(["status" => "error", "message" => "Email is already registered."]);
        exit;
    }

    // Securely hash the password using bcrypt
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Insert user into database
    $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
    $insertStmt->execute([
        'name' => $name,
        'email' => $email,
        'password' => $hashedPassword,
        'role' => $role
    ]);

    http_response_code(201); // Created status code
    echo json_encode(["status" => "success", "message" => "Registration successful."]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>