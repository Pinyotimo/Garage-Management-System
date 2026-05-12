<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require __DIR__ . '/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['name']) && !empty($data['phone']) && !empty($data['email'])) {
    try {
        $sql = "INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['name'], $data['phone'], $data['email']]);

        // Get the newly inserted customer ID
        $customerId = $pdo->lastInsertId();

        echo json_encode([
            "status" => "success",
            "message" => "Customer added successfully!",
            "customer_id" => $customerId
        ]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Name, phone, and email are required"]);
}
