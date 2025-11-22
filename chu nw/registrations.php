<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Public: Add registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data)) {
        $data = $_POST;
    }

    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $location = trim($data['location'] ?? '');
    $program_id = isset($data['program_id']) ? intval($data['program_id']) : null;
    $attendees = intval($data['attendees'] ?? 1);

    $errors = [];
    if ($name === '') {
        $errors[] = 'Name is required';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    if ($attendees < 1) {
        $errors[] = 'Attendees must be at least 1';
    }


    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }
    
    // Duplicate-check and optional cooldown before inserting
    // Cooldown in minutes: registrations within this window from the same email for the same program will be rejected
    $DUPLICATE_COOLDOWN_MINUTES = 1440; // 24 hours
    try {
        // detect whether the registrations table has a program_id column (migration may not have been run)
        $colStmt = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
        $colStmt->execute();
        $hasProgramId = (bool)$colStmt->fetch(PDO::FETCH_ASSOC);

        if ($hasProgramId && $program_id) {
            // duplicate check by program_id + email
            $dup = $pdo->prepare('SELECT id, created_at FROM registrations WHERE program_id = ? AND email = ? ORDER BY created_at DESC LIMIT 1');
            $dup->execute([$program_id, $email]);
            $row = $dup->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $created = strtotime($row['created_at']);
                if ($created !== false) {
                    $diffMinutes = (time() - $created) / 60;
                    if ($diffMinutes < $DUPLICATE_COOLDOWN_MINUTES) {
                        http_response_code(409);
                        echo json_encode(['success' => false, 'error' => 'You have already registered for this program']);
                        exit;
                    }
                }
            }
            $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$program_id, $name, $email, $phone ?: null, $location ?: null, $attendees]);
        } else {
            // No program_id column or no program supplied — fallback to generic behavior
            if ($hasProgramId) {
                // program_id column exists but program not supplied: consider NULL
                if ($email && $location) {
                    $dup = $pdo->prepare('SELECT id, created_at FROM registrations WHERE program_id IS NULL AND email = ? AND location = ? ORDER BY created_at DESC LIMIT 1');
                    $dup->execute([$email, $location]);
                    $row = $dup->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $created = strtotime($row['created_at']);
                        if ($created !== false) {
                            $diffMinutes = (time() - $created) / 60;
                            if ($diffMinutes < $DUPLICATE_COOLDOWN_MINUTES) {
                                http_response_code(409);
                                echo json_encode(['success' => false, 'error' => 'You have already registered']);
                                exit;
                            }
                        }
                    }
                }
                $stmt = $pdo->prepare('INSERT INTO registrations (program_id, name, email, phone, location, attendees, created_at) VALUES (NULL, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$name, $email, $phone ?: null, $location ?: null, $attendees]);
            } else {
                // registrations table doesn't have program_id column — older schema
                if ($email && $location) {
                    $dup = $pdo->prepare('SELECT id, created_at FROM registrations WHERE email = ? AND location = ? ORDER BY created_at DESC LIMIT 1');
                    $dup->execute([$email, $location]);
                    $row = $dup->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $created = strtotime($row['created_at']);
                        if ($created !== false) {
                            $diffMinutes = (time() - $created) / 60;
                            if ($diffMinutes < $DUPLICATE_COOLDOWN_MINUTES) {
                                http_response_code(409);
                                echo json_encode(['success' => false, 'error' => 'You have already registered']);
                                exit;
                            }
                        }
                    }
                }
                $stmt = $pdo->prepare('INSERT INTO registrations (name, email, phone, location, attendees, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$name, $email, $phone ?: null, $location ?: null, $attendees]);
            }
        }
    } catch (Throwable $e) {
        // If it's a PDO exception due to duplicate unique index, return 409
        if ($e instanceof PDOException) {
            $sqlState = $e->getCode();
            if (strpos($sqlState, '230') === 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Duplicate registration']);
                exit;
            }
        }
        http_response_code(500);
        // return the real error in debug mode, otherwise generic
        $msg = (defined('DEBUG') && DEBUG) ? $e->getMessage() : 'Server error';
        echo json_encode(['success' => false, 'error' => $msg]);
        exit;
    }
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'id' => (int)$id, 'program_id' => $program_id]);
    exit;
}

// Admin-only actions
function ensure_admin() {
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

// List registrations
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ensure_admin();
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = ?');
        $stmt->execute([$id]);
        $reg = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reg) {
            http_response_code(404);
            echo json_encode(['error' => 'Registration not found']);
            exit;
        }
        echo json_encode($reg);
    } else {
        $stmt = $pdo->query('SELECT * FROM registrations ORDER BY created_at DESC');
        echo json_encode($stmt->fetchAll());
    }
    exit;
}

// Edit registration
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare('UPDATE registrations SET name=?, email=?, phone=?, location=?, attendees=? WHERE id=?');
    $stmt->execute([$data['name'], $data['email'], $data['phone'] ?? '', $data['location'] ?? '', intval($data['attendees'] ?? 1), $data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Delete registration
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare('DELETE FROM registrations WHERE id=?');
    $stmt->execute([$data['id']]);
    echo json_encode(['success' => true]);
    exit;
}
?>
