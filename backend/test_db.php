<?php
require __DIR__ . '/db.php';

 // This pulls in your connection code

try {
    $stmt = $pdo->query("SELECT * FROM customers");
    $user = $stmt->fetch();

    echo "Successfully connected! Found customer: " . $user['name'];
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
