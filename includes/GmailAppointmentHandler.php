<?php
require_once 'GmailService.php';

/**
 * Gmail Appointment Handler
 * Handles Gmail notifications for appointment status changes
 */
class GmailAppointmentHandler {
    private $gmailService;
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->gmailService = new GmailService($connection);
    }
    
    /**
     * Send appointment approval notification
     */
    public function sendApprovalNotification($appointment_id) {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointment_id);
            
            if (!$appointment) {
                throw new Exception('Appointment not found');
            }
            
            // Send email
            $success = $this->gmailService->sendAppointmentApproval($appointment);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Gmail approval notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send appointment rejection notification
     */
    public function sendRejectionNotification($appointment_id) {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointment_id);
            
            if (!$appointment) {
                throw new Exception('Appointment not found');
            }
            
            // Send email
            $success = $this->gmailService->sendAppointmentRejection($appointment);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Gmail rejection notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send appointment reschedule notification
     */
    public function sendRescheduleNotification($appointment_id) {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointment_id);
            
            if (!$appointment) {
                throw new Exception('Appointment not found');
            }
            
            // Send email
            $success = $this->gmailService->sendAppointmentReschedule($appointment);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Gmail reschedule notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get appointment details with client information
     */
    private function getAppointmentDetails($appointment_id) {
        $query = "SELECT a.*, c.name as client_name, c.contact_number as client_phone, c.email as client_email 
                  FROM appointments a 
                  JOIN clients c ON a.client_id = c.client_id 
                  WHERE a.appointment_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
}
?>