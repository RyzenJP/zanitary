<?php
require_once 'SMSService.php';

/**
 * Appointment SMS Handler
 * Handles SMS notifications for appointment status changes
 */
class AppointmentSMSHandler {
    private $smsService;
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->smsService = new SMSService($connection);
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
            
            // Send SMS
            $success = $this->smsService->sendAppointmentApproval($appointment);
            
            // Log the attempt
            $this->logSMSAttempt($appointment_id, 'approval', $appointment['client_phone'], $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("SMS approval notification error: " . $e->getMessage());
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
            
            // Send SMS
            $success = $this->smsService->sendAppointmentRejection($appointment);
            
            // Log the attempt
            $this->logSMSAttempt($appointment_id, 'rejection', $appointment['client_phone'], $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("SMS rejection notification error: " . $e->getMessage());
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
            
            // Send SMS
            $success = $this->smsService->sendAppointmentReschedule($appointment);
            
            // Log the attempt
            $this->logSMSAttempt($appointment_id, 'reschedule', $appointment['client_phone'], $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("SMS reschedule notification error: " . $e->getMessage());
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
    
    /**
     * Log SMS attempt
     */
    private function logSMSAttempt($appointment_id, $sms_type, $phone_number, $success) {
        try {
            // Create sms_logs table if it doesn't exist
            $create_table = "CREATE TABLE IF NOT EXISTS sms_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                appointment_id INT NULL,
                sms_type VARCHAR(50),
                phone_number VARCHAR(20) NOT NULL,
                message TEXT,
                success BOOLEAN NOT NULL,
                response_message TEXT,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $this->conn->query($create_table);
            
            // Insert log entry
            $stmt = $this->conn->prepare("INSERT INTO sms_logs (appointment_id, sms_type, phone_number, message, success) VALUES (?, ?, ?, ?, ?)");
            $message = "SMS notification for " . $sms_type;
            $stmt->bind_param("isssi", $appointment_id, $sms_type, $phone_number, $message, $success);
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error logging SMS attempt: " . $e->getMessage());
        }
    }
}
?>