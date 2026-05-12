<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require __DIR__ . '/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['job_id'])) {
    try {
        $sql = "UPDATE jobs SET status = 'done' WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$data['job_id']]);

        echo json_encode(["status" => "success", "message" => "Job marked as complete!"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid job ID"]);
}
?>