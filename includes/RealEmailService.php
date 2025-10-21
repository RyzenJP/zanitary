<?php
/**
 * Real Email Service using PHP's mail() function
 * This service sends actual emails without requiring PHPMailer
 */
class RealEmailService {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Send email using PHP's mail() function
     */
    public function sendEmail($to, $subject, $message, $headers = '') {
        try {
            // Set default headers if not provided
            if (empty($headers)) {
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: Sanitary Management System <noreply@sanitarysystem.com>\r\n";
                $headers .= "Reply-To: noreply@sanitarysystem.com\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
            }
            
            // Send email
            $success = mail($to, $subject, $message, $headers);
            
            // Log email attempt
            $this->logEmailAttempt($to, $subject, $message, $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            $this->logEmailAttempt($to, $subject, $message, false);
            return false;
        }
    }
    
    /**
     * Send appointment approval email
     */
    public function sendAppointmentApproval($appointment) {
        $subject = "Appointment Approved - Sanitary Management System";
        $message = $this->getAppointmentApprovalTemplate($appointment);
        
        return $this->sendEmail($appointment['client_email'], $subject, $message);
    }
    
    /**
     * Send appointment rejection email
     */
    public function sendAppointmentRejection($appointment) {
        $subject = "Appointment Rejected - Sanitary Management System";
        $message = $this->getAppointmentRejectionTemplate($appointment);
        
        return $this->sendEmail($appointment['client_email'], $subject, $message);
    }
    
    /**
     * Send appointment reschedule email
     */
    public function sendAppointmentReschedule($appointment) {
        $subject = "Appointment Rescheduled - Sanitary Management System";
        $message = $this->getAppointmentRescheduleTemplate($appointment);
        
        return $this->sendEmail($appointment['client_email'], $subject, $message);
    }
    
    /**
     * Get appointment approval email template
     */
    private function getAppointmentApprovalTemplate($appointment) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #28a745; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>✅ Appointment Approved</h2>
                </div>
                <div class='content'>
                    <p>Dear " . htmlspecialchars($appointment['client_name']) . ",</p>
                    <p>Great news! Your appointment has been <strong>approved</strong>.</p>
                    <p><strong>Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> " . date('F j, Y', strtotime($appointment['appointment_date'])) . "</li>
                        <li><strong>Time:</strong> " . date('g:i A', strtotime($appointment['appointment_time'])) . "</li>
                        <li><strong>Purpose:</strong> " . htmlspecialchars($appointment['purpose']) . "</li>
                        <li><strong>Location:</strong> " . htmlspecialchars($appointment['location']) . "</li>
                    </ul>
                    <p>Please arrive on time for your appointment. If you have any questions, please contact us.</p>
                </div>
                <div class='footer'>
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get appointment rejection email template
     */
    private function getAppointmentRejectionTemplate($appointment) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>❌ Appointment Rejected</h2>
                </div>
                <div class='content'>
                    <p>Dear " . htmlspecialchars($appointment['client_name']) . ",</p>
                    <p>We regret to inform you that your appointment has been <strong>rejected</strong>.</p>
                    <p><strong>Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> " . date('F j, Y', strtotime($appointment['appointment_date'])) . "</li>
                        <li><strong>Time:</strong> " . date('g:i A', strtotime($appointment['appointment_time'])) . "</li>
                        <li><strong>Purpose:</strong> " . htmlspecialchars($appointment['purpose']) . "</li>
                        <li><strong>Location:</strong> " . htmlspecialchars($appointment['location']) . "</li>
                    </ul>
                    <p>You may submit a new appointment request at a different time. If you have any questions, please contact us.</p>
                </div>
                <div class='footer'>
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get appointment reschedule email template
     */
    private function getAppointmentRescheduleTemplate($appointment) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #ffc107; color: #333; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>🔄 Appointment Rescheduled</h2>
                </div>
                <div class='content'>
                    <p>Dear " . htmlspecialchars($appointment['client_name']) . ",</p>
                    <p>Your appointment has been <strong>rescheduled</strong>.</p>
                    <p><strong>New Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> " . date('F j, Y', strtotime($appointment['appointment_date'])) . "</li>
                        <li><strong>Time:</strong> " . date('g:i A', strtotime($appointment['appointment_time'])) . "</li>
                        <li><strong>Purpose:</strong> " . htmlspecialchars($appointment['purpose']) . "</li>
                        <li><strong>Location:</strong> " . htmlspecialchars($appointment['location']) . "</li>
                    </ul>
                    <p>Please note the new date and time. If you have any questions, please contact us.</p>
                </div>
                <div class='footer'>
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Log email attempt to database
     */
    private function logEmailAttempt($recipient_email, $subject, $message, $success) {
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
            $stmt->bind_param("sssi", $recipient_email, $subject, $message, $success);
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error logging email attempt: " . $e->getMessage());
        }
    }
}
?>