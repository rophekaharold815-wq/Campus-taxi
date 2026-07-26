<?php
$host = 'localhost';
$db   = 'campus_taxi';
$user = 'root';
$pass = ''; 

// Initialize the variable as null explicitly outside the block
$pdo = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    // Tell PDO to throw exceptions when an error happens
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // If connection fails, stop everything immediately and output the error
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed: " . $e->getMessage()]);
    exit;
}
?>