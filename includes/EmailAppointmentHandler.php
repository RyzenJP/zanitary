<?php
require_once 'EmailService.php';

/**
 * Email Appointment Handler
 * Handles email notifications for appointment status changes
 */
class EmailAppointmentHandler {
    private $emailService;
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->emailService = new EmailService($connection);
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
            $success = $this->emailService->sendAppointmentApproval($appointment);
            
            // Log the attempt
            $this->logEmailAttempt($appointment['client_email'], 'Appointment Approved', $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Email approval notification error: " . $e->getMessage());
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
            $success = $this->emailService->sendAppointmentRejection($appointment);
            
            // Log the attempt
            $this->logEmailAttempt($appointment['client_email'], 'Appointment Rejected', $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Email rejection notification error: " . $e->getMessage());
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
            $success = $this->emailService->sendAppointmentReschedule($appointment);
            
            // Log the attempt
            $this->logEmailAttempt($appointment['client_email'], 'Appointment Rescheduled', $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Email reschedule notification error: " . $e->getMessage());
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
     * Log email attempt
     */
    private function logEmailAttempt($recipient_email, $subject, $success) {
        try {
            // Create email_logs table if it doesn't exist
            $create_table = "CREATE TABLE IF NOT EXISTS email_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                recipient_email VARCHAR(255) NOT NULL,
                subject VARCHAR(500) NOT NULL,
                message TEXT,
                success BOOLEAN NOT NULL,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $this->conn->query($create_table);
            
            // Insert log entry
            $stmt = $this->conn->prepare("INSERT INTO email_logs (recipient_email, subject, message, success) VALUES (?, ?, ?, ?)");
            $message = "Email notification: " . $subject;
            $stmt->bind_param("sssi", $recipient_email, $subject, $message, $success);
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error logging email attempt: " . $e->getMessage());
        }
    }
}
?>