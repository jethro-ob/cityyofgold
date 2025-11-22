<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    if ($username === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing username or password']);
        exit;
    }
    try {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            // regenerate session id to prevent fixation
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            echo json_encode(['success' => true]);
            exit;
        } else {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
            exit;
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
        exit;
    }
}
// Logout
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}
// Edit admin (for password change or username change)
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $admin_id = $_SESSION['admin_id'] ?? null;
    if (!$admin_id) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $username = $data['username'] ?? null;
    $password = $data['password'] ?? null;
    $updateFields = [];
    $params = [];
    if ($username) {
        $updateFields[] = 'username = ?';
        $params[] = $username;
    }
    if ($password) {
        $updateFields[] = 'password = ?';
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }
    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['error' => 'No fields to update']);
        exit;
    }
    $params[] = $admin_id;
    $stmt = $pdo->prepare('UPDATE admins SET ' . implode(', ', $updateFields) . ' WHERE id = ?');
    $stmt->execute($params);
    echo json_encode(['success' => true]);
    exit;
}
// Check session
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['loggedIn' => isset($_SESSION['admin_id']), 'admin_id' => $_SESSION['admin_id'] ?? null]);
    exit;
}
?>
