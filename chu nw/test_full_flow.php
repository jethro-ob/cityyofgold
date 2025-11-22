<?php
echo "Testing registration and count update...\n";

require 'api/db.php';

// First, get current counts
echo "Current counts:\n";
$stmt = $pdo->query('SELECT program_id, COUNT(*) as count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id');
$current = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($current as $row) {
    echo "Program {$row['program_id']}: {$row['count']}\n";
}

// Insert a test registration
$uniqueEmail = 'test_' . time() . '@example.com';
echo "\nInserting test registration for program 1 with email: $uniqueEmail\n";

$stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
$result = $stmt->execute([1, 'Test User', $uniqueEmail, '1234567890', 1]);

if ($result) {
    echo "Registration inserted successfully!\n";
    
    // Get updated counts
    echo "\nUpdated counts:\n";
    $stmt = $pdo->query('SELECT program_id, COUNT(*) as count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id');
    $updated = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($updated as $row) {
        echo "Program {$row['program_id']}: {$row['count']}\n";
    }
    
    // Test the API
    echo "\nAPI response:\n";
    $json = file_get_contents('http://localhost/chu%20nw/api/registration_counts.php');
    echo $json . "\n";
    
} else {
    echo "Failed to insert registration\n";
}
?>