<?php
/**
 * Gmail Service - Sends actual Gmail notifications using PHPMailer
 * Uses your existing PHPMailer installation
 */

require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';
require_once __DIR__ . '/../phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class GmailService {
    private $conn;
    private $mailer;
    
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->mailer = new PHPMailer(true);
        $this->setupGmail();
    }
    
    /**
     * Setup Gmail SMTP configuration
     */
    private function setupGmail() {
        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host = 'smtp.gmail.com';
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = 'your-gmail@gmail.com'; // Change this
            $this->mailer->Password = 'your-app-password'; // Change this
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = 587;
            
            // Recipients
            $this->mailer->setFrom('your-gmail@gmail.com', 'Sanitary System Admin');
            $this->mailer->addReplyTo('your-gmail@gmail.com', 'Sanitary System Admin');
            
            // Content
            $this->mailer->isHTML(true);
            $this->mailer->CharSet = 'UTF-8';
            
        } catch (Exception $e) {
            error_log("Gmail setup error: " . $e->getMessage());
        }
    }
    
    /**
     * Send Gmail notification
     */
    public function sendEmail($to, $subject, $message, $template = null, $variables = []) {
        try {
            // Use template if provided
            if ($template && defined('EMAIL_TEMPLATES') && isset(EMAIL_TEMPLATES[$template])) {
                $message = $this->parseTemplate(EMAIL_TEMPLATES[$template], $variables);
                $subject = $this->parseTemplate(EMAIL_TEMPLATES[$template . '_subject'], $variables);
            }
            
            // Clear previous recipients
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            
            // Add recipient
            $this->mailer->addAddress($to);
            
            // Set subject and body
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $message;
            $this->mailer->AltBody = strip_tags($message); // Plain text version
            
            // Send email
            $emailSent = $this->mailer->send();
            
            // Log the email attempt
            $this->logEmailAttempt($to, $subject, $message, $emailSent);
            
            if ($emailSent) {
                return [
                    'success' => true,
                    'message' => "Gmail sent successfully to {$to}",
                    'to' => $to,
                    'subject' => $subject,
                    'message_content' => $message
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Failed to send Gmail to {$to}"
                ];
            }
            
        } catch (Exception $e) {
            // Log the error
            $this->logEmailAttempt($to, $subject, $message, false, $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Gmail error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Parse template with variables
     */
    private function parseTemplate($template, $variables) {
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        return $template;
    }
    
    /**
     * Log email attempt
     */
    private function logEmailAttempt($to, $subject, $message, $success, $error = null) {
        try {
            // Create email_logs table if it doesn't exist
            $createTable = "CREATE TABLE IF NOT EXISTS email_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                recipient_email VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT,
                success TINYINT(1) NOT NULL,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            mysqli_query($this->conn, $createTable);
            
            // Insert log record
            $query = "INSERT INTO email_logs (recipient_email, subject, message, success) 
                      VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $successValue = $success ? 1 : 0;
            $stmt->bind_param("sssi", $to, $subject, $message, $successValue);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Error logging email attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Test Gmail service
     */
    public function testService() {
        $testEmail = 'test@example.com';
        $testSubject = 'Test Gmail from Sanitary System';
        $testMessage = 'This is a test Gmail from your sanitary system using PHPMailer.';
        
        return $this->sendEmail($testEmail, $testSubject, $testMessage);
    }
    
    /**
     * Get client email by client ID
     */
    public function getClientEmail($clientId) {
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
    
    /**
     * Update Gmail credentials
     */
    public function updateCredentials($gmail, $appPassword) {
        try {
            $this->mailer->Username = $gmail;
            $this->mailer->Password = $appPassword;
            $this->mailer->setFrom($gmail, 'Sanitary System Admin');
            $this->mailer->addReplyTo($gmail, 'Sanitary System Admin');
            
            return ['success' => true, 'message' => 'Gmail credentials updated successfully'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error updating credentials: ' . $e->getMessage()];
        }
    }
}
?>
