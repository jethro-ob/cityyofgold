<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Public: Add message (anyone can POST a message)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Accept JSON body or standard form POST
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data)) {
        // fall back to $_POST (form submissions)
        $data = $_POST;
    }

    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $subject = trim($data['subject'] ?? '');
    $content = trim($data['message'] ?? $data['content'] ?? '');

    $errors = [];
    if ($name === '') {
        $errors[] = 'Name is required';
    }
    if ($content === '') {
        $errors[] = 'Message content is required';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO messages (name, email, phone, subject, content, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$name, $email, $phone ?: null, $subject ?: null, $content]);
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'id' => (int)$id]);
    exit;
}

// Admin-only actions: list, edit, delete
function ensure_admin() {
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

// List messages
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ensure_admin();
    $stmt = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC');
    echo json_encode($stmt->fetchAll());
    exit;
}

// Edit message
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare('UPDATE messages SET name=?, email=?, phone=?, subject=?, content=? WHERE id=?');
    $stmt->execute([$data['name'], $data['email'], $data['phone'] ?? '', $data['subject'] ?? '', $data['content'], $data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Delete message
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    ensure_admin();
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare('DELETE FROM messages WHERE id=?');
    $stmt->execute([$data['id']]);
    echo json_encode(['success' => true]);
    exit;
}
?>
