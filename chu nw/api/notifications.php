<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));

switch ($method) {
    case 'GET':
        if (isset($_GET['type'])) {
            getNotificationsByType($_GET['type']);
        } else {
            getAllNotifications();
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['action']) && $data['action'] === 'send') {
            sendNotification($data);
        } else {
            createNotification($data);
        }
        break;
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        updateNotification($data);
        break;
    case 'DELETE':
        if (isset($_GET['id'])) {
            deleteNotification($_GET['id']);
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

function getAllNotifications() {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->query("
            SELECT n.*, 
                   CASE 
                       WHEN n.recipient_type = 'member' THEN m.first_name 
                       ELSE 'All Members' 
                   END as recipient_name
            FROM notifications n 
            LEFT JOIN members m ON n.recipient_id = m.id 
            ORDER BY n.created_at DESC 
            LIMIT 100
        ");
        
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getNotificationsByType($type) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            SELECT n.*, 
                   CASE 
                       WHEN n.recipient_type = 'member' THEN m.first_name 
                       ELSE 'All Members' 
                   END as recipient_name
            FROM notifications n 
            LEFT JOIN members m ON n.recipient_id = m.id 
            WHERE n.type = ? 
            ORDER BY n.created_at DESC 
            LIMIT 50
        ");
        $stmt->execute([$type]);
        
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function createNotification($data) {
    try {
        $pdo = getDbConnection();
        
        // Validate required fields
        $requiredFields = ['type', 'title', 'message', 'recipient_type'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Missing required field: $field"]);
                return;
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications 
            (type, title, message, recipient_type, recipient_id, channel, scheduled_at, status, metadata, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
        ");
        
        $stmt->execute([
            $data['type'],
            $data['title'],
            $data['message'],
            $data['recipient_type'],
            $data['recipient_id'] ?? null,
            $data['channel'] ?? 'email',
            $data['scheduled_at'] ?? null,
            json_encode($data['metadata'] ?? [])
        ]);
        
        $notificationId = $pdo->lastInsertId();
        
        // Log the communication
        logCommunication($notificationId, $data, $pdo);
        
        echo json_encode([
            'success' => true,
            'id' => $notificationId,
            'message' => 'Notification created successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function sendNotification($data) {
    try {
        $pdo = getDbConnection();
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Notification ID required']);
            return;
        }
        
        // Get notification details
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
        $stmt->execute([$data['id']]);
        $notification = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$notification) {
            http_response_code(404);
            echo json_encode(['error' => 'Notification not found']);
            return;
        }
        
        // Simulate sending notification
        $result = simulateSendNotification($notification);
        
        if ($result['success']) {
            // Update notification status
            $updateStmt = $pdo->prepare("
                UPDATE notifications 
                SET status = 'sent', sent_at = NOW(), 
                    delivery_details = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([
                json_encode($result['details']),
                $data['id']
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Notification sent successfully',
                'details' => $result['details']
            ]);
        } else {
            // Update notification status to failed
            $updateStmt = $pdo->prepare("
                UPDATE notifications 
                SET status = 'failed', 
                    delivery_details = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([
                json_encode(['error' => $result['error']]),
                $data['id']
            ]);
            
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $result['error']
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateNotification($data) {
    try {
        $pdo = getDbConnection();
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Notification ID required']);
            return;
        }
        
        $updates = [];
        $params = [];
        
        $allowedFields = ['title', 'message', 'channel', 'scheduled_at', 'status'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid fields to update']);
            return;
        }
        
        $params[] = $data['id'];
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET " . implode(', ', $updates) . ", updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute($params);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification updated successfully'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function deleteNotification($id) {
    try {
        $pdo = getDbConnection();
        
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Notification deleted successfully'
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Notification not found']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function logCommunication($notificationId, $data, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO communication_log 
            (type, recipient_type, recipient_id, subject, message, channel, status, metadata, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
        ");
        
        $stmt->execute([
            $data['type'],
            $data['recipient_type'],
            $data['recipient_id'] ?? null,
            $data['title'],
            $data['message'],
            $data['channel'] ?? 'email',
            json_encode([
                'notification_id' => $notificationId,
                'metadata' => $data['metadata'] ?? []
            ])
        ]);
    } catch (Exception $e) {
        error_log("Failed to log communication: " . $e->getMessage());
    }
}

function simulateSendNotification($notification) {
    // Simulate different notification channels
    switch ($notification['channel']) {
        case 'email':
            return simulateEmailSend($notification);
        case 'sms':
            return simulateSmsSend($notification);
        case 'push':
            return simulatePushNotification($notification);
        default:
            return [
                'success' => false,
                'error' => 'Unsupported notification channel'
            ];
    }
}

function simulateEmailSend($notification) {
    // In a real implementation, this would integrate with an email service
    // like SendGrid, Mailgun, or AWS SES
    
    $success = rand(1, 10) > 1; // 90% success rate simulation
    
    if ($success) {
        return [
            'success' => true,
            'details' => [
                'channel' => 'email',
                'provider' => 'simulated_email_service',
                'message_id' => 'email_' . uniqid(),
                'delivered_at' => date('Y-m-d H:i:s'),
                'recipient_count' => $notification['recipient_type'] === 'all' ? rand(50, 200) : 1
            ]
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Email delivery failed - simulated error'
        ];
    }
}

function simulateSmsSend($notification) {
    // In a real implementation, this would integrate with SMS services
    // like Twilio, AWS SNS, or Azure Communication Services
    
    $success = rand(1, 10) > 2; // 80% success rate simulation
    
    if ($success) {
        return [
            'success' => true,
            'details' => [
                'channel' => 'sms',
                'provider' => 'simulated_sms_service',
                'message_id' => 'sms_' . uniqid(),
                'delivered_at' => date('Y-m-d H:i:s'),
                'recipient_count' => $notification['recipient_type'] === 'all' ? rand(30, 150) : 1,
                'cost' => '$' . number_format(rand(5, 50) / 100, 2)
            ]
        ];
    } else {
        return [
            'success' => false,
            'error' => 'SMS delivery failed - simulated error'
        ];
    }
}

function simulatePushNotification($notification) {
    // In a real implementation, this would integrate with push notification services
    // like Firebase Cloud Messaging, Apple Push Notification Service, etc.
    
    $success = rand(1, 10) > 1; // 90% success rate simulation
    
    if ($success) {
        return [
            'success' => true,
            'details' => [
                'channel' => 'push',
                'provider' => 'simulated_push_service',
                'message_id' => 'push_' . uniqid(),
                'delivered_at' => date('Y-m-d H:i:s'),
                'recipient_count' => $notification['recipient_type'] === 'all' ? rand(40, 180) : 1,
                'platforms' => ['ios' => rand(10, 90), 'android' => rand(10, 90)]
            ]
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Push notification delivery failed - simulated error'
        ];
    }
}

// Utility function to get notification templates
function getNotificationTemplates() {
    return [
        'welcome' => [
            'title' => 'Welcome to City of Gold International Ministries!',
            'message' => 'Welcome to our church family! We\'re excited to have you join us on this spiritual journey.',
            'channel' => 'email'
        ],
        'registration_confirmation' => [
            'title' => 'Registration Confirmed',
            'message' => 'Your registration has been confirmed. We look forward to seeing you!',
            'channel' => 'email'
        ],
        'event_reminder' => [
            'title' => 'Event Reminder',
            'message' => 'Don\'t forget about the upcoming event you registered for.',
            'channel' => 'push'
        ],
        'weekly_update' => [
            'title' => 'Weekly Church Update',
            'message' => 'Here\'s what\'s happening this week at our church.',
            'channel' => 'email'
        ],
        'prayer_request' => [
            'title' => 'New Prayer Request',
            'message' => 'A member has submitted a new prayer request.',
            'channel' => 'email'
        ]
    ];
}

// Handle template requests
if (isset($_GET['templates'])) {
    echo json_encode(getNotificationTemplates());
    exit;
}
?>