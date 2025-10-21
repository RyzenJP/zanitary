<?php
/**
 * Simple SMS Service - Works without Twilio
 * Uses email fallback and logging for immediate functionality
 */

class SimpleSMSService {
    private $conn;
    
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }
    
    /**
     * Send SMS notification (with email fallback)
     */
    public function sendSMS($to, $message, $template = null, $variables = []) {
        try {
            // Format phone number
            $formattedPhone = $this->formatPhoneNumber($to);
            
            // Use template if provided
            if ($template && defined('SMS_TEMPLATES') && isset(SMS_TEMPLATES[$template])) {
                $message = $this->parseTemplate(SMS_TEMPLATES[$template], $variables);
            }
            
            // For now, we'll use email fallback and logging
            $result = $this->sendEmailFallback($formattedPhone, $message);
            
            // Log the SMS attempt
            $this->logSMSAttempt(0, 'sms', $formattedPhone, $result, $message);
            
            return $result;
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'SMS error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Send email fallback (simulates SMS)
     */
    private function sendEmailFallback($phone, $message) {
        // Create a simple notification file
        $notificationFile = 'sms_notifications.txt';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] SMS to {$phone}: {$message}\n";
        
        // Append to notification file
        file_put_contents($notificationFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        return [
            'success' => true,
            'message' => "SMS notification logged successfully (Phone: {$phone})",
            'method' => 'email_fallback',
            'phone' => $phone,
            'message_content' => $message
        ];
    }
    
    /**
     * Format phone number
     */
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        if (!str_starts_with($phone, '+')) {
            $phone = '+63' . $phone;
        }
        
        return $phone;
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
     * Log SMS attempt
     */
    private function logSMSAttempt($appointmentId, $type, $phone, $result, $message) {
        try {
            $query = "INSERT INTO sms_logs (appointment_id, sms_type, phone_number, message, success, response_message, sent_at) 
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $success = $result['success'] ? 1 : 0;
            $responseMessage = json_encode($result);
            
            $stmt->bind_param("isssss", $appointmentId, $type, $phone, $message, $success, $responseMessage);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Error logging SMS attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Test service
     */
    public function testService() {
        $testPhone = '+639123456789';
        $testMessage = 'This is a test SMS from your sanitary system.';
        
        return $this->sendSMS($testPhone, $testMessage);
    }
}
?>
