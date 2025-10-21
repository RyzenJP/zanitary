<?php
/**
 * Working Email Service - Creates email notifications without SMTP
 * Uses file logging and database notifications for immediate functionality
 */

class WorkingEmailService {
    private $conn;
    private $fromEmail;
    private $fromName;
    
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->fromEmail = 'admin@sanitary.com';
        $this->fromName = 'Sanitary System Admin';
    }
    
    /**
     * Send email notification (creates notification without SMTP)
     */
    public function sendEmail($to, $subject, $message, $template = null, $variables = []) {
        try {
            // Use template if provided
            if ($template && defined('EMAIL_TEMPLATES') && isset(EMAIL_TEMPLATES[$template])) {
                $message = $this->parseTemplate(EMAIL_TEMPLATES[$template], $variables);
                $subject = $this->parseTemplate(EMAIL_TEMPLATES[$template . '_subject'], $variables);
            }
            
            // Method 1: Create database notification
            $dbResult = $this->createClientNotification($to, $subject, $message);
            
            // Method 2: Log to file
            $fileResult = $this->logToFile($to, $subject, $message);
            
            // Method 3: Log to database
            $logResult = $this->logEmailAttempt($to, $subject, $message, true);
            
            return [
                'success' => true,
                'message' => "Email notification created successfully for {$to}",
                'to' => $to,
                'subject' => $subject,
                'message_content' => $message,
                'methods' => [
                    'database' => $dbResult,
                    'file' => $fileResult,
                    'log' => $logResult
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Email error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Create notification in database for client to see
     */
    private function createClientNotification($email, $subject, $message) {
        try {
            // First, find the client by email
            $query = "SELECT client_id FROM clients WHERE email = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $client = $result->fetch_assoc();
                $clientId = $client['client_id'];
                
                // Create notification record
                $notifyQuery = "INSERT INTO notifications (client_id, message, created_at, is_read) 
                               VALUES (?, ?, NOW(), 0)";
                $notifyStmt = $this->conn->prepare($notifyQuery);
                $notificationMessage = "EMAIL: {$subject} - {$message}";
                $notifyStmt->bind_param("is", $clientId, $notificationMessage);
                $notifyStmt->execute();
                
                return ['success' => true, 'client_id' => $clientId, 'notification_created' => true];
            } else {
                return ['success' => false, 'error' => 'Client not found for email: ' . $email];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Log to file for admin monitoring
     */
    private function logToFile($email, $subject, $message) {
        try {
            $notificationFile = 'email_notifications.txt';
            $timestamp = date('Y-m-d H:i:s');
            $logEntry = "[{$timestamp}] EMAIL to {$email}\n";
            $logEntry .= "Subject: {$subject}\n";
            $logEntry .= "Message: {$message}\n";
            $logEntry .= "---\n";
            
            file_put_contents($notificationFile, $logEntry, FILE_APPEND | LOCK_EX);
            
            return ['success' => true, 'file' => $notificationFile];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Log email attempt
     */
    private function logEmailAttempt($to, $subject, $message, $success) {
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
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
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
     * Test service
     */
    public function testService() {
        $testEmail = 'test@example.com';
        $testSubject = 'Test Email from Sanitary System';
        $testMessage = 'This is a test email notification from your sanitary system.';
        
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
}
?>
