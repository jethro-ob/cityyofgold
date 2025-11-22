<?php
require 'api/db.php';

echo "Testing registration insertion...\n";

try {
    $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $result = $stmt->execute([1, 'Test User ' . time(), 'test' . time() . '@email.com', '123456789', 1]);
    echo 'Registration inserted: ' . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    echo 'Insert ID: ' . $pdo->lastInsertId() . "\n";
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}

echo "\nChecking counts after insertion:\n";
require 'api/registration_counts.php';
?>