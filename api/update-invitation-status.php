<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $guest_id = $data['id'] ?? null;
    $invitation_sent = $data['invitation_sent'] ?? null;
    
    if ($guest_id === null || $invitation_sent === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing id or invitation_sent']);
        exit;
    }
    
    $db = getDb();
    $stmt = $db->prepare('UPDATE guests SET invitation_sent = ? WHERE id = ?');
    $result = $stmt->execute([$invitation_sent ? 1 : 0, $guest_id]);
    
    if ($result) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'guest_id' => $guest_id,
            'invitation_sent' => $invitation_sent ? 1 : 0,
            'message' => 'Invitation status updated'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to update database']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
