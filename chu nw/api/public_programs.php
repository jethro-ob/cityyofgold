<?php
require 'db.php';
header('Content-Type: application/json');

// Public: lightweight programs list for frontend (no auth)
try {
    $sql = 'SELECT p.id, p.name, p.icon, p.location, p.flyer, p.flyer_thumb, COALESCE(r.cnt,0) AS registration_count '
         . 'FROM programs p '
         . 'LEFT JOIN (SELECT program_id, COUNT(*) AS cnt FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id) r '
         . 'ON p.id = r.program_id '
         . 'ORDER BY p.id DESC';
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load programs']);
}

?>
