<?php
require_once 'db.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'client_request':
            // Client requesting appointment
            $clientId = $_POST['client_id'] ?? null;
            $locationId = $_POST['location_id'] ?? null;
            $date = $_POST['scheduled_date'] ?? null;
            $time = $_POST['scheduled_time'] ?? null;
            $reason = $_POST['reason'] ?? '';
            $serviceType = $_POST['service_type'] ?? 'regular';
            
            if (!$clientId || !$locationId || !$date || !$time) {
                throw new Exception('Required fields are missing');
            }
            
            $stmt = $conn->prepare("INSERT INTO appointments 
                (client_id, location_id, appointment_date, appointment_time, reason, service_type, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->bind_param("iissss", $clientId, $locationId, $date, $time, $reason, $serviceType);
            
            if ($stmt->execute()) {
                $response = [
                    'success' => true,
                    'message' => 'Appointment request submitted successfully',
                    'appointment_id' => $stmt->insert_id
                ];
            } else {
                throw new Exception('Failed to create appointment: ' . $stmt->error);
            }
            break;
            
        case 'cancel_appointment':
            // Cancel appointment
            $appointmentId = $_POST['appointment_id'] ?? null;
            
            if (!$appointmentId) {
                throw new Exception('Appointment ID is required');
            }
            
            // Verify the client owns this appointment
            $clientId = $_SESSION['client_id'];
            $checkStmt = $conn->prepare("SELECT client_id FROM appointments WHERE appointment_id = ?");
            $checkStmt->bind_param("i", $appointmentId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $appointment = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if (!$appointment || $appointment['client_id'] != $clientId) {
                throw new Exception('You are not authorized to cancel this appointment');
            }
            
            $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ?");
            $stmt->bind_param("i", $appointmentId);
            
            if ($stmt->execute()) {
                $response = [
                    'success' => true,
                    'message' => 'Appointment cancelled successfully'
                ];
            } else {
                throw new Exception('Failed to cancel appointment: ' . $stmt->error);
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);
?>