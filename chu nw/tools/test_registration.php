<?php
// Test registration script
require_once 'api/db.php';

$test_data = [
    'program_id' => '1',
    'name' => 'Test User',
    'email' => 'test@example.com',
    'phone' => '1234567890',
    'attendees' => 1
];

// Simulate the POST request to registrations API
$_POST = $test_data;
$_SERVER['REQUEST_METHOD'] = 'POST';

// Start output buffering to capture the API response
ob_start();
include 'api/registrations.php';
$response = ob_get_clean();

echo "API Response:\n";
echo $response;
echo "\n\nChecking counts after registration:\n";
include 'api/registration_counts.php';
?>