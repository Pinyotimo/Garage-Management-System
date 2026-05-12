<?php
require __DIR__ . '/db.php';

try {
    // Check existing tables
    echo "Existing tables:\n";
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($tables);

    echo "\n\n";

    // Create jobs table if it doesn't exist
    if (!in_array('jobs', $tables)) {
        echo "Creating jobs table...\n";
        $pdo->exec("
            CREATE TABLE jobs (
                id SERIAL PRIMARY KEY,
                vehicle_id INTEGER NOT NULL REFERENCES vehicles(id),
                description TEXT NOT NULL,
                status VARCHAR(20) DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "Jobs table created successfully!\n";
    } else {
        echo "Jobs table already exists.\n";
    }

    // Check jobs table structure
    echo "\nJobs table structure:\n";
    $stmt = $pdo->query("SELECT column_name, data_type, is_nullable FROM information_schema.columns WHERE table_name = 'jobs' ORDER BY ordinal_position");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "{$col['column_name']}: {$col['data_type']} ({$col['is_nullable']})\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
