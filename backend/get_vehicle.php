<?php
// backend/get_vehicle.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require __DIR__ . '/db.php';

try {
    // 1. Ensure the table actually exists and has data
    $stmt = $pdo->query("SELECT id, license_plate, make FROM vehicles"); 
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. Debugging: If the array is empty, it returns [], which is valid JSON but shows nothing in Vue
    echo json_encode($cars);
} catch (Exception $e) {
    http_response_code(500); // Send a real error code
    echo json_encode(["error" => $e->getMessage()]);
}