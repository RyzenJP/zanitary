<?php
/**
 * PHPMailer Service Class
 * Following YouTube tutorial best practices
 */

require_once 'phpmailer_config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class PHPMailerService {
    private $mail;
    private $conn;
    
    public function __construct($database_connection = null) {
        $this->conn = $database_connection;
        $this->initializePHPMailer();
    }
    
    /**
     * Initialize PHPMailer with Gmail SMTP settings
     */
    private function initializePHPMailer() {
        $this->mail = new PHPMailer(true);
        
        try {
            // Server settings
            $this->mail->isSMTP();
            $this->mail->Host = MAIL_HOST;
            $this->mail->SMTPAuth = MAIL_SMTP_AUTH;
            $this->mail->Username = MAIL_USERNAME;
            $this->mail->Password = MAIL_PASSWORD;
            $this->mail->SMTPSecure = MAIL_SMTP_SECURE;
            $this->mail->Port = MAIL_PORT;
            
            // Debug settings
            if (MAIL_DEBUG > 0) {
                $this->mail->SMTPDebug = MAIL_DEBUG;
            }
            
            // Sender info
            $this->mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $this->mail->isHTML(true);
            
        } catch (Exception $e) {
            error_log("PHPMailer initialization failed: " . $e->getMessage());
            throw new Exception("Failed to initialize PHPMailer: " . $e->getMessage());
        }
    }
    
    /**
     * Send email using PHPMailer
     */
    public function sendEmail($to, $subject, $body, $altBody = '') {
        try {
            // Clear previous recipients
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();
            
            // Add recipient
            $this->mail->addAddress($to);
            
            // Set email content
            $this->mail->Subject = $subject;
            $this->mail->Body = $body;
            $this->mail->AltBody = $altBody ?: strip_tags($body);
            
            // Send email
            $result = $this->mail->send();
            
            // Log email attempt
            $this->logEmailAttempt($to, $subject, $result, '');
            
            return [
                'success' => true,
                'message' => 'Email sent successfully',
                'to' => $to,
                'subject' => $subject
            ];
            
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            error_log("PHPMailer send failed: " . $errorMessage);
            
            // Log failed attempt
            $this->logEmailAttempt($to, $subject, false, $errorMessage);
            
            return [
                'success' => false,
                'message' => $errorMessage,
                'to' => $to,
                'subject' => $subject
            ];
        }
    }
    
    /**
     * Send appointment approval notification
     */
    public function sendAppointmentApproval($appointmentId) {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            // Get email template
            $template = EMAIL_TEMPLATES['appointment_approved'];
            
            // Replace placeholders
            $subject = str_replace(
                ['{date}', '{time}'],
                [$appointment['appointment_date'], $appointment['appointment_time']],
                $template['subject']
            );
            
            $body = str_replace(
                ['{date}', '{time}'],
                [$appointment['appointment_date'], $appointment['appointment_time']],
                $template['body']
            );
            
            // Send email
            return $this->sendEmail($appointment['email'], $subject, $body);
            
        } catch (Exception $e) {
            error_log("Appointment approval email failed: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Send appointment rejection notification
     */
    public function sendAppointmentRejection($appointmentId, $reason = '') {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            // Get email template
            $template = EMAIL_TEMPLATES['appointment_rejected'];
            
            // Replace placeholders
            $subject = str_replace(
                ['{date}', '{time}'],
                [$appointment['appointment_date'], $appointment['appointment_time']],
                $template['subject']
            );
            
            $body = str_replace(
                ['{date}', '{time}', '{reason}'],
                [$appointment['appointment_date'], $appointment['appointment_time'], $reason],
                $template['body']
            );
            
            // Send email
            return $this->sendEmail($appointment['email'], $subject, $body);
            
        } catch (Exception $e) {
            error_log("Appointment rejection email failed: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Send appointment reschedule notification
     */
    public function sendAppointmentReschedule($appointmentId, $newDate, $newTime) {
        try {
            // Get appointment details
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            // Get email template
            $template = EMAIL_TEMPLATES['appointment_rescheduled'];
            
            // Replace placeholders
            $subject = str_replace(
                ['{new_date}', '{new_time}'],
                [$newDate, $newTime],
                $template['subject']
            );
            
            $body = str_replace(
                ['{new_date}', '{new_time}'],
                [$newDate, $newTime],
                $template['body']
            );
            
            // Send email
            return $this->sendEmail($appointment['email'], $subject, $body);
            
        } catch (Exception $e) {
            error_log("Appointment reschedule email failed: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Get appointment details from database
     */
    private function getAppointmentDetails($appointmentId) {
        if (!$this->conn) {
            return null;
        }
        
        $stmt = $this->conn->prepare("
            SELECT a.*, c.email, c.phone, c.name as client_name
            FROM appointments a
            JOIN clients c ON a.client_id = c.client_id
            WHERE a.appointment_id = ?
        ");
        
        $stmt->bind_param("i", $appointmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Log email attempt to database
     */
    private function logEmailAttempt($to, $subject, $success, $errorMessage = '') {
        if (!$this->conn) {
            return;
        }
        
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO email_logs (recipient_email, subject, status, sent_at, error_message)
                VALUES (?, ?, ?, NOW(), ?)
            ");
            
            $status = $success ? 'sent' : 'failed';
            $stmt->bind_param("ssss", $to, $subject, $status, $errorMessage);
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Failed to log email attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Test PHPMailer configuration
     */
    public function testConfiguration() {
        try {
            // Test SMTP connection
            $this->mail->smtpConnect();
            $this->mail->smtpClose();
            
            return [
                'success' => true,
                'message' => 'PHPMailer configuration is working correctly'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'PHPMailer configuration test failed: ' . $e->getMessage()
            ];
        }
    }
}
?>
