<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Ensure flyer columns exist (safe on MySQL 8+)
try {
    $pdo->exec("ALTER TABLE programs ADD COLUMN IF NOT EXISTS flyer VARCHAR(255) DEFAULT NULL");
    $pdo->exec("ALTER TABLE programs ADD COLUMN IF NOT EXISTS flyer_thumb VARCHAR(255) DEFAULT NULL");
    // add a times column to store service times as JSON text
    $pdo->exec("ALTER TABLE programs ADD COLUMN IF NOT EXISTS times TEXT DEFAULT NULL");
} catch (\Throwable $e) {
    // ignore; older MySQL may not support IF NOT EXISTS - that's okay
}

// Public: List programs (GET) with registration counts
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // LEFT JOIN registrations to compute counts per program
    $sql = 'SELECT p.*, COALESCE(r.cnt, 0) AS registration_count FROM programs p LEFT JOIN (SELECT program_id, COUNT(*) AS cnt FROM registrations WHERE program_id IS NOT NULL GROUP BY program_id) r ON p.id = r.program_id ORDER BY p.id DESC';
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // decode times JSON if present and cast numeric fields
    foreach ($rows as &$row) {
        if (isset($row['times']) && $row['times'] !== null) {
            $decoded = json_decode($row['times'], true);
            $row['times'] = is_array($decoded) ? $decoded : [];
        } else {
            $row['times'] = [];
        }
        if (isset($row['registration_count'])) {
            $row['registration_count'] = (int)$row['registration_count'];
        }
    }
    unset($row);
    echo json_encode($rows);
    exit;
}

// From here on, require admin session
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Add program
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // require admin session
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $name = trim($data['name'] ?? '');
    $icon = trim($data['icon'] ?? '');
    $location = trim($data['location'] ?? '');
    if ($name === '' || $icon === '' || $location === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing fields']);
        exit;
    }
    $stmt = $pdo->prepare('INSERT INTO programs (name, icon, location) VALUES (?, ?, ?)');
    $stmt->execute([$name, $icon, $location]);
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'id' => (int)$id]);
    exit;
}

// Edit program
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $id = (int)($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $icon = trim($data['icon'] ?? '');
    $location = trim($data['location'] ?? '');
    $flyer = isset($data['flyer']) ? trim($data['flyer']) : null;
    $flyer_thumb = isset($data['flyer_thumb']) ? trim($data['flyer_thumb']) : null;
    // times can be an array or a JSON string
    $times = null;
    if (isset($data['times'])) {
        if (is_array($data['times'])) {
            $times = json_encode(array_values($data['times']));
        } else {
            $t = trim($data['times']);
            $times = $t === '' ? null : $t;
        }
    }
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid id']);
        exit;
    }
    // Update with flyer fields if provided
    if ($flyer !== null || $flyer_thumb !== null) {
        $stmt = $pdo->prepare('UPDATE programs SET name=?, icon=?, location=?, flyer=?, flyer_thumb=?, times=? WHERE id=?');
        $stmt->execute([$name, $icon, $location, $flyer, $flyer_thumb, $times, $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE programs SET name=?, icon=?, location=?, times=? WHERE id=?');
        $stmt->execute([$name, $icon, $location, $times, $id]);
    }
    echo json_encode(['success' => true]);
    exit;
}

// Delete program
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid id']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM programs WHERE id=?');
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}
?>
