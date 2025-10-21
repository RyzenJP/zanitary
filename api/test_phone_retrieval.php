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
require_once '../includes/AppointmentSMSHandler.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    $appointmentId = $_POST['appointment_id'] ?? null;
    
    if (!$appointmentId) {
        throw new Exception('Missing appointment ID');
    }
    
    // Initialize SMS handler
    $smsHandler = new AppointmentSMSHandler($conn);
    
    // Test phone retrieval
    $result = $smsHandler->testPhoneRetrieval($appointmentId);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
