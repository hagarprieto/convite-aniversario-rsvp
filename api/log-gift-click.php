<?php
// Silent gift click logger
// Logs each guest's click on gift buttons without notifying the frontend

include '../includes/db.php';

header('Content-Type: application/json');

// Get JSON payload
$data = json_decode(file_get_contents('php://input'), true);

// Extract and validate data
$gift_id = isset($data['gift_id']) && $data['gift_id'] !== '' ? (int)$data['gift_id'] : null;
$guest_id = isset($data['guest_id']) ? (int)$data['guest_id'] : null;

// Log the click if guest_id is valid
if ($guest_id) {
    try {
        $pdo = getDb();
        $stmt = $pdo->prepare(
            'INSERT INTO gift_clicks (gift_id, guest_id, ip_address) VALUES (?, ?, ?)'
        );
        $stmt->execute([$gift_id, $guest_id, $_SERVER['REMOTE_ADDR']]);
        
        http_response_code(200);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        // Silent failure - log but don't expose error to frontend
        http_response_code(200);
        echo json_encode(['success' => true]);
    }
} else {
    // Even if guest_id is missing, return success to prevent frontend errors
    http_response_code(200);
    echo json_encode(['success' => true]);
}
?>
