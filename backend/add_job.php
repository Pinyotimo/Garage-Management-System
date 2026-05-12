<?php
// backend/add_job.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require __DIR__ . '/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['vehicle_id']) && !empty($data['description'])) {
    try {
        $sql = "INSERT INTO jobs (vehicle_id, description, status) VALUES (?, ?, 'pending')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['vehicle_id'], $data['description']]);
        
        echo json_encode(["status" => "success", "message" => "Job card created successfully!"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
