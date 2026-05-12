<?php
// backend/db.php
$host = '127.0.0.1';
$port = '5436'; // Fixed to match your psql terminal
$db   = 'garage_system';
$user = 'postgres';
$pass = 'steve123'; // Replace with your real pgAdmin password

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
