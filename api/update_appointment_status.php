<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($appointment_id) || empty($status)) {
        throw new Exception('Appointment ID and status are required');
    }
    
    // Update appointment status
    $query = "UPDATE appointments SET status = ?, notes = ?, updated_at = NOW() WHERE appointment_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssi", $status, $notes, $appointment_id);
    
    if ($stmt->execute()) {
        // Send email notification if email service is available
        if (file_exists('../includes/RealEmailService.php')) {
            require_once '../includes/RealEmailService.php';
            $emailService = new RealEmailService($conn);
            
            // Get appointment details for email
            $appointment_query = "SELECT a.*, c.name as client_name, c.email as client_email 
                                 FROM appointments a 
                                 JOIN clients c ON a.client_id = c.client_id 
                                 WHERE a.appointment_id = ?";
            $appointment_stmt = $conn->prepare($appointment_query);
            $appointment_stmt->bind_param("i", $appointment_id);
            $appointment_stmt->execute();
            $appointment_result = $appointment_stmt->get_result();
            
            if ($appointment_result && $appointment_result->num_rows > 0) {
                $appointment = $appointment_result->fetch_assoc();
                
                // Send appropriate email based on status
                switch ($status) {
                    case 'approved':
                        $emailService->sendAppointmentApproval($appointment);
                        break;
                    case 'rejected':
                        $emailService->sendAppointmentRejection($appointment);
                        break;
                    case 'rescheduled':
                        $emailService->sendAppointmentReschedule($appointment);
                        break;
                }
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Appointment status updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update appointment status');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>