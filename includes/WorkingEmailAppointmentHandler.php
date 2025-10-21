<?php
require_once __DIR__ . '/WorkingEmailService.php';

class WorkingEmailAppointmentHandler {
    private $emailService;
    private $conn;
    
    public function __construct($dbConnection) {
        $this->emailService = new WorkingEmailService($dbConnection);
        $this->conn = $dbConnection;
    }
    
    public function sendApprovalNotification($appointmentId) {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientEmail = $this->getClientEmail($appointment['client_id']);
            if (!$clientEmail) {
                return ['success' => false, 'message' => 'Client email not found'];
            }
            
            $variables = [
                'date' => date('M d, Y', strtotime($appointment['appointment_date'])),
                'time' => date('h:i A', strtotime($appointment['appointment_time']))
            ];
            
            $result = $this->emailService->sendEmail($clientEmail, null, null, 'appointment_approved', $variables);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending approval email: ' . $e->getMessage()];
        }
    }
    
    public function sendRejectionNotification($appointmentId, $reason = '') {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientEmail = $this->getClientEmail($appointment['client_id']);
            if (!$clientEmail) {
                return ['success' => false, 'message' => 'Client email not found'];
            }
            
            $variables = [
                'date' => date('M d, Y', strtotime($appointment['appointment_date'])),
                'time' => date('h:i A', strtotime($appointment['appointment_time'])),
                'reason' => $reason ?: 'No reason provided'
            ];
            
            $result = $this->emailService->sendEmail($clientEmail, null, null, 'appointment_rejected', $variables);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending rejection email: ' . $e->getMessage()];
        }
    }
    
    public function sendRescheduleNotification($appointmentId, $newDate, $newTime) {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientEmail = $this->getClientEmail($appointment['client_id']);
            if (!$clientEmail) {
                return ['success' => false, 'message' => 'Client email not found'];
            }
            
            $variables = [
                'new_date' => date('M d, Y', strtotime($newDate)),
                'new_time' => date('h:i A', strtotime($newTime))
            ];
            
            $result = $this->emailService->sendEmail($clientEmail, null, null, 'appointment_rescheduled', $variables);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending reschedule email: ' . $e->getMessage()];
        }
    }
    
    private function getAppointmentDetails($appointmentId) {
        $query = "SELECT a.*, c.name as client_name, c.email 
                  FROM appointments a 
                  JOIN clients c ON a.client_id = c.client_id 
                  WHERE a.appointment_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $appointmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0 ? $result->fetch_assoc() : null;
    }
    
    private function getClientEmail($clientId) {
        $query = "SELECT email FROM clients WHERE client_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $clientId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['email'];
        }
        
        return null;
    }
    
    public function testEmailRetrieval($appointmentId) {
        $appointment = $this->getAppointmentDetails($appointmentId);
        if (!$appointment) {
            return ['success' => false, 'message' => 'Appointment not found'];
        }
        
        $clientEmail = $this->getClientEmail($appointment['client_id']);
        return [
            'success' => true,
            'appointment_id' => $appointmentId,
            'client_id' => $appointment['client_id'],
            'client_name' => $appointment['client_name'],
            'email_found' => !empty($clientEmail),
            'email_address' => $clientEmail,
            'appointment_date' => $appointment['appointment_date'],
            'appointment_time' => $appointment['appointment_time']
        ];
    }
}
?>
