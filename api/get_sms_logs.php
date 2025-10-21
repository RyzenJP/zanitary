<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once '../db.php';

try {
    $limit = $_GET['limit'] ?? 50;
    $limit = min($limit, 100); // Max 100 records
    
    $query = "SELECT * FROM sms_logs ORDER BY sent_at DESC LIMIT ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = [
            'id' => $row['id'],
            'appointment_id' => $row['appointment_id'],
            'sms_type' => $row['sms_type'],
            'phone_number' => $row['phone_number'],
            'message' => $row['message'],
            'success' => (bool)$row['success'],
            'response_message' => $row['response_message'],
            'sent_at' => $row['sent_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => count($logs)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching SMS logs: ' . $e->getMessage()
    ]);
}
?>
