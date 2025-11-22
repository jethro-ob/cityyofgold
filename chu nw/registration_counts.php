<?php
require 'db.php';
header('Content-Type: application/json');

try {
    // Return an object with total and counts map so frontend can update UI easily
    // Check if program_id column exists
    $col = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
    $col->execute();
    $hasProgram = (bool)$col->fetch(PDO::FETCH_ASSOC);

    $counts = [];
    if ($hasProgram) {
        $stmt = $pdo->query("SELECT program_id, COUNT(*) AS count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $counts[(string)$r['program_id']] = (int)$r['count'];
        }
        $totalStmt = $pdo->query('SELECT COUNT(*) as total FROM registrations');
        $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($totalRow['total'] ?? 0);
    } else {
        // Older schema - just return total and empty counts
        $totalStmt = $pdo->query('SELECT COUNT(*) as total FROM registrations');
        $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($totalRow['total'] ?? 0);
        $counts = new stdClass();
    }
    echo json_encode(['total' => $total, 'counts' => $counts]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'failed']);
}

?>
