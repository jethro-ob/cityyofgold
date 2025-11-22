<?php
// registrations.php
// Clean, minimal registration API.
require 'db.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function jsonError($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

function ensure_admin() {
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

// Helper to get request data (JSON or form-encoded)
function getRequestData() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (is_array($data)) return $data;
    // fallback to $_POST
    return $_POST;
}

// POST: public registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = getRequestData();
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '') ?: null;
    $location = trim($data['location'] ?? '') ?: null;
    $program_id = isset($data['program_id']) && $data['program_id'] !== '' ? intval($data['program_id']) : null;
    $attendees = max(1, intval($data['attendees'] ?? 1));

    // Validation
    $errors = [];
    if ($name === '') $errors[] = 'Name is required';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if ($attendees < 1) $errors[] = 'Attendees must be at least 1';
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    // Duplicate cooldown (minutes)
    $DUPLICATE_COOLDOWN_MINUTES = 60; // 1 hour

    try {
        $pdo->beginTransaction();

        // detect program_id column existence
        $colStmt = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
        $colStmt->execute();
        $hasProgramId = (bool)$colStmt->fetch(PDO::FETCH_ASSOC);

        // duplicate check by email + program (if present) or email only
        if ($hasProgramId && $program_id) {
            $dup = $pdo->prepare('SELECT created_at FROM registrations WHERE program_id = ? AND email = ? ORDER BY created_at DESC LIMIT 1');
            $dup->execute([$program_id, $email]);
        } else {
            $dup = $pdo->prepare('SELECT created_at FROM registrations WHERE email = ? ORDER BY created_at DESC LIMIT 1');
            $dup->execute([$email]);
        }
        $last = $dup->fetch(PDO::FETCH_ASSOC);
        if ($last && isset($last['created_at'])) {
            $created = strtotime($last['created_at']);
            if ($created !== false) {
                $diffMinutes = (time() - $created) / 60;
                if ($diffMinutes < $DUPLICATE_COOLDOWN_MINUTES) {
                    $pdo->rollBack();
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => 'You have recently registered. Please try again later.']);
                    exit;
                }
            }
        }

        // Insert
        if ($hasProgramId) {
            $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$program_id, $name, $email, $phone, $location, $attendees]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO registrations (name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$name, $email, $phone, $location, $attendees]);
        }

        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
        echo json_encode(['success' => true, 'id' => $id, 'program_id' => $program_id]);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Handle duplicate-key like errors gracefully
        if ($e instanceof PDOException) {
            $code = $e->getCode();
            if (strpos($code, '230') === 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Duplicate registration']);
                exit;
            }
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
        exit;
    }
}

// Admin endpoints: list, get, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ensure_admin();
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }
        echo json_encode($row);
        exit;
    }
    $stmt = $pdo->query('SELECT * FROM registrations ORDER BY created_at DESC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data) || empty($data)) jsonError('Invalid input', 400);
    $stmt = $pdo->prepare('UPDATE registrations SET name=?, email=?, phone=?, location=?, attendees=?, program_id=? WHERE id=?');
    $stmt->execute([
        $data['name'] ?? '',
        $data['email'] ?? '',
        $data['phone'] ?? null,
        $data['location'] ?? null,
        intval($data['attendees'] ?? 1),
        isset($data['program_id']) && $data['program_id'] !== '' ? intval($data['program_id']) : null,
        intval($data['id'])
    ]);
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id'])) jsonError('Missing id', 400);
    $stmt = $pdo->prepare('DELETE FROM registrations WHERE id = ?');
    $stmt->execute([intval($data['id'])]);
    echo json_encode(['success' => true]);
    exit;
}

// Fallback
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>
