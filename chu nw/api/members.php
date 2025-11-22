<?php
require_once 'db.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // Get all members or search members
            $search = $_GET['search'] ?? '';
            $ministry = $_GET['ministry'] ?? '';
            $status = $_GET['status'] ?? 'active';
            
            $sql = "SELECT m.*, 
                           COUNT(r.id) as registration_count,
                           GROUP_CONCAT(DISTINCT mm.ministry_name) as ministries
                    FROM members m 
                    LEFT JOIN registrations r ON m.email = r.email 
                    LEFT JOIN member_ministries mm ON m.id = mm.member_id
                    WHERE m.status = ?";
            $params = [$status];
            
            if ($search) {
                $sql .= " AND (m.name LIKE ? OR m.email LIKE ? OR m.phone LIKE ?)";
                $searchTerm = "%{$search}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if ($ministry) {
                $sql .= " AND mm.ministry_name = ?";
                $params[] = $ministry;
            }
            
            $sql .= " GROUP BY m.id ORDER BY m.name";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
            
        case 'POST':
            // Create new member
            $data = json_decode(file_get_contents('php://input'), true);
            
            $required = ['name', 'email'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new Exception("$field is required");
                }
            }
            
            // Check if member already exists
            $stmt = $pdo->prepare("SELECT id FROM members WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                throw new Exception("Member with this email already exists");
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO members (name, email, phone, address, birth_date, join_date, status, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['birth_date'] ?? null,
                $data['join_date'] ?? date('Y-m-d'),
                $data['status'] ?? 'active',
                $data['notes'] ?? null
            ]);
            
            $memberId = $pdo->lastInsertId();
            
            // Add ministries if provided
            if (!empty($data['ministries'])) {
                foreach ($data['ministries'] as $ministry) {
                    $stmt = $pdo->prepare("INSERT INTO member_ministries (member_id, ministry_name) VALUES (?, ?)");
                    $stmt->execute([$memberId, $ministry]);
                }
            }
            
            echo json_encode(['success' => true, 'id' => $memberId]);
            break;
            
        case 'PUT':
            // Update existing member
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                throw new Exception("Member ID is required");
            }
            
            $stmt = $pdo->prepare("
                UPDATE members 
                SET name=?, email=?, phone=?, address=?, birth_date=?, status=?, notes=? 
                WHERE id=?
            ");
            $stmt->execute([
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['birth_date'] ?? null,
                $data['status'] ?? 'active',
                $data['notes'] ?? null,
                $data['id']
            ]);
            
            // Update ministries
            if (isset($data['ministries'])) {
                // Remove existing ministries
                $stmt = $pdo->prepare("DELETE FROM member_ministries WHERE member_id = ?");
                $stmt->execute([$data['id']]);
                
                // Add new ministries
                foreach ($data['ministries'] as $ministry) {
                    $stmt = $pdo->prepare("INSERT INTO member_ministries (member_id, ministry_name) VALUES (?, ?)");
                    $stmt->execute([$data['id'], $ministry]);
                }
            }
            
            echo json_encode(['success' => true]);
            break;
            
        case 'DELETE':
            // Soft delete member
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                throw new Exception("Member ID is required");
            }
            
            $stmt = $pdo->prepare("UPDATE members SET status = 'inactive' WHERE id = ?");
            $stmt->execute([$data['id']]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}