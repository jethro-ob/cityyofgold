<?php
require 'api/db.php';

echo "Testing database connection...\n";

try {
    $result = $pdo->query('SELECT COUNT(*) as count FROM registrations');
    $count = $result->fetchColumn();
    echo "Total registrations: $count\n";
    
    $result = $pdo->query('SELECT program_id, COUNT(*) as count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id');
    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
    echo "Program counts:\n";
    print_r($rows);
    
    echo "\nRunning registration_counts.php API:\n";
    include 'api/registration_counts.php';
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>