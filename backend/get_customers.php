<?php
// backend/get_customers.php
header("Access-Control-Allow-Origin: *"); // Allows Vue to talk to this PHP script
header("Content-Type: application/json"); // Tells Vue this is data, not a webpage

require __DIR__ . '/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM customers");
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($customers); // Converts your database rows into JSON
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
