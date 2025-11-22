<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Helper: count admins
$countStmt = $pdo->query('SELECT COUNT(*) AS c FROM admins');
$countRow = $countStmt->fetch(PDO::FETCH_ASSOC);
$adminsCount = (int)($countRow['c'] ?? 0);

// For most actions require an admin session. Exception: allow creating the very first admin when none exist.
// This enables initial bootstrap via the web UI or API.


// GET: if unauthenticated return count only for bootstrap; if authenticated return list
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['count' => $adminsCount]);
        exit;
    }
    $stmt = $pdo->query('SELECT id, username FROM admins ORDER BY id ASC');
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// POST: create or update admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    if ($username === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing username or password']);
        exit;
    }
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
        exit;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        // If exists, update password
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        // If there are existing admins and we're not logged in, disallow creating new ones
        if ($adminsCount > 0 && !isset($_SESSION['admin_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        if ($row) {
            $u = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
            $u->execute([$hash, $row['id']]);
            echo json_encode(['success' => true, 'message' => 'Updated existing admin']);
            exit;
        }
        $i = $pdo->prepare('INSERT INTO admins (username, password) VALUES (?, ?)');
        $i->execute([$username, $hash]);
        echo json_encode(['success' => true, 'message' => 'Created admin']);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB error']);
        exit;
    }
}

// DELETE: remove admin by id
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid id']);
        exit;
    }
    try {
        // prevent deleting the last admin or allow only when logged in
        if (!isset($_SESSION['admin_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        // prevent deleting self
        if ((int)$_SESSION['admin_id'] === $id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Cannot delete active admin']);
            exit;
        }
        $stmt = $pdo->prepare('DELETE FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB error']);
        exit;
    }
}

// PUT: update admin by id (change username and/or password)
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $admin_id = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    if (!$admin_id) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $id = (int)($data['id'] ?? 0);
    $username = isset($data['username']) ? trim($data['username']) : null;
    $password = $data['password'] ?? null;
    if ($id <= 0) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid id']); exit; }
    $updateFields = [];
    $params = [];
    if ($username) {
        // ensure username is not taken by another admin
        $check = $pdo->prepare('SELECT id FROM admins WHERE username = ? AND id != ?');
        $check->execute([$username, $id]);
        if ($check->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['success'=>false,'error'=>'Username already taken']);
            exit;
        }
        $updateFields[] = 'username = ?'; $params[] = $username;
    }
    if ($password) {
        if (strlen($password) < 6) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Password too short']); exit; }
        $updateFields[] = 'password = ?'; $params[] = password_hash($password, PASSWORD_DEFAULT);
    }
    if (empty($updateFields)) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'No fields']); exit; }
    $params[] = $id;
    $stmt = $pdo->prepare('UPDATE admins SET ' . implode(', ', $updateFields) . ' WHERE id = ?');
    try { $stmt->execute($params); echo json_encode(['success'=>true]); exit; } catch (PDOException $e) { http_response_code(500); echo json_encode(['success'=>false,'error'=>'DB error']); exit; }
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

?>
