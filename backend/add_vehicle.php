<?php
// backend/add_vehicle.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require __DIR__ . '/db.php';

// Get the data sent from Vue
$data = json_decode(file_get_contents("php://input"), true);

if ($data) {
    try {
        $sql = "INSERT INTO vehicles (customer_id, make, model, license_plate) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['customer_id'],
            $data['make'],
            $data['model'],
            $data['license_plate']
        ]);
        
        echo json_encode(["status" => "success", "message" => "Vehicle added!"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
