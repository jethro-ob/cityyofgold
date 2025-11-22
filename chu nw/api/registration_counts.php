<?php
require 'db.php';

// Only send headers if running via web server
if (isset($_SERVER['HTTP_HOST'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
}

try {
    // Get total count
    $totalStmt = $pdo->query('SELECT COUNT(*) as total FROM registrations');
    $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $total = (int)($totalRow['total'] ?? 0);
    
    // Get per-program counts
    $counts = [];
    $stmt = $pdo->query("SELECT program_id, COUNT(*) AS count FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($rows as $row) {
        $counts[(string)$row['program_id']] = (int)$row['count'];
    }
    
    // Convert to object to ensure JSON object format
    $response = [
        'total' => $total,
        'counts' => (object)$counts
    ];
    
    echo json_encode($response);
    
} catch (Throwable $e) {
    if (isset($_SERVER['HTTP_HOST'])) {
        http_response_code(500);
    }
    echo json_encode(['error' => 'Failed to get registration counts']);
}
?>
