<?php
// Seed sample registrations.
// Usage: php tools/seed_registrations.php [counts_per_program]
require __DIR__ . '/../api/db.php';
try {
    $countsPerProgram = isset($argv[1]) ? intval($argv[1]) : 3;
    if ($countsPerProgram < 1) $countsPerProgram = 1;
    $programs = [1,2,3];
    $now = time();
    $inserted = 0;
    // detect program_id column
    $col = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
    $col->execute();
    $hasProgram = (bool)$col->fetch(PDO::FETCH_ASSOC);

    foreach ($programs as $pid) {
        for ($i=0;$i<$countsPerProgram;$i++) {
            $ts = $now + $i;
            $name = "Seed User {$pid}_{$i}_{$ts}";
            $email = sprintf('seed+%d_%d_%d@example.test', $pid, $i, $ts);
            $phone = '0000000000';
            $attendees = 1;
            if ($hasProgram) {
                $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$pid, $name, $email, $phone, null, $attendees]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO registrations (name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$name, $email, $phone, null, $attendees]);
            }
            $inserted++;
        }
    }
    echo "Inserted {$inserted} seed registrations ({$countsPerProgram} per program).\n";
    exit(0);
} catch (Throwable $e) {
    echo "Error seeding registrations: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

?>
