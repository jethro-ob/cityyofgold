<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Debug: Starting registration counts API test\n";

try {
    echo "Debug: Including db.php\n";
    require 'api/db.php';
    echo "Debug: Database connected\n";
    
    echo "Debug: Getting total count\n";
    $totalStmt = $pdo->query('SELECT COUNT(*) as total FROM registrations');
    $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $total = (int)($totalRow['total'] ?? 0);
    echo "Debug: Total = $total\n";
    
    echo "Debug: Getting per-program counts\n";
    $counts = [];
    $stmt = $pdo->query("SELECT program_id, COUNT(*) AS count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Debug: Found " . count($rows) . " program groups\n";
    
    foreach ($rows as $row) {
        $counts[(string)$row['program_id']] = (int)$row['count'];
        echo "Debug: Program {$row['program_id']} = {$row['count']}\n";
    }
    
    $response = [
        'total' => $total,
        'counts' => (object)$counts
    ];
    
    echo "Debug: Final response = " . json_encode($response) . "\n";
    
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>