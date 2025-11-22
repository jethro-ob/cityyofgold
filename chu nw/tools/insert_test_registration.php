<?php
// Insert a test registration using the project's DB connection.
// Usage: php tools/insert_test_registration.php [program_id]
require __DIR__ . '/../api/db.php';
try {
    $program_id = isset($argv[1]) ? intval($argv[1]) : 1;
    $ts = time();
    $name = 'CLI Test '.$ts;
    $email = 'cli-test-'.$ts.'@example.test';
    $phone = '0000000000';
    $attendees = 1;

    // Detect if program_id column exists
    $col = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
    $col->execute();
    $hasProgram = (bool)$col->fetch(PDO::FETCH_ASSOC);

    if ($hasProgram) {
        $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$program_id, $name, $email, $phone, null, $attendees]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO registrations (name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$name, $email, $phone, null, $attendees]);
    }

    $id = $pdo->lastInsertId();
    echo "Inserted registration id={$id} email={$email} program_id=".($hasProgram ? $program_id : 'NULL')."\n";
    exit(0);
} catch (Throwable $e) {
    echo "Error inserting registration: " . $e->getMessage() . "\n";
    exit(1);
}

?>
