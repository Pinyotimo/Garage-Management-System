<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require __DIR__ . '/db.php';

try {
    $stmt = $pdo->query(
        "SELECT j.*, v.license_plate, v.make FROM jobs j LEFT JOIN vehicles v ON j.vehicle_id = v.id ORDER BY j.id DESC"
    );
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($jobs);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
