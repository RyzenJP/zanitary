<?php
/**
 * SMS Service for sending SMS notifications
 * Supports Twilio and Vonage (Nexmo) services
 */
class SMSService {
    private $conn;
    private $service;
    
    public function __construct($connection, $service = 'twilio') {
        $this->conn = $connection;
        $this->service = $service;
    }
    
    /**
     * Send SMS message
     */
    public function sendSMS($phone_number, $message) {
        try {
            // Format phone number
            $formatted_number = $this->formatPhoneNumber($phone_number);
            
            // Send SMS based on service
            switch ($this->service) {
                case 'twilio':
                    return $this->sendViaTwilio($formatted_number, $message);
                case 'vonage':
                    return $this->sendViaVonage($formatted_number, $message);
                default:
                    throw new Exception('Unsupported SMS service: ' . $this->service);
            }
            
        } catch (Exception $e) {
            error_log("SMS sending error: " . $e->getMessage());
            $this->logSMSAttempt(null, $phone_number, $message, false, $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send SMS via Twilio
     */
    private function sendViaTwilio($phone_number, $message) {
        $account_sid = TWILIO_ACCOUNT_SID;
        $auth_token = TWILIO_AUTH_TOKEN;
        $from_number = TWILIO_PHONE_NUMBER;
        
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$account_sid}/Messages.json";
        
        $data = [
            'From' => $from_number,
            'To' => $phone_number,
            'Body' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $account_sid . ':' . $auth_token);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $success = ($http_code == 201);
        $this->logSMSAttempt(null, $phone_number, $message, $success, $response);
        
        return $success;
    }
    
    /**
     * Send SMS via Vonage (Nexmo)
     */
    private function sendViaVonage($phone_number, $message) {
        $api_key = VONAGE_API_KEY;
        $api_secret = VONAGE_API_SECRET;
        $from_number = VONAGE_FROM_NUMBER;
        
        $url = "https://rest.nexmo.com/sms/json";
        
        $data = [
            'api_key' => $api_key,
            'api_secret' => $api_secret,
            'to' => $phone_number,
            'from' => $from_number,
            'text' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $response_data = json_decode($response, true);
        $success = ($http_code == 200 && isset($response_data['messages'][0]['status']) && $response_data['messages'][0]['status'] == '0');
        
        $this->logSMSAttempt(null, $phone_number, $message, $success, $response);
        
        return $success;
    }
    
    /**
     * Format phone number
     */
    private function formatPhoneNumber($phone_number) {
        // Remove all non-numeric characters
        $phone_number = preg_replace('/[^0-9]/', '', $phone_number);
        
        // Add country code if not present
        if (strlen($phone_number) == 10) {
            $phone_number = SMS_COUNTRY_CODE . $phone_number;
        } elseif (strlen($phone_number) == 11 && substr($phone_number, 0, 1) == '0') {
            $phone_number = SMS_COUNTRY_CODE . substr($phone_number, 1);
        }
        
        return $phone_number;
    }
    
    /**
     * Send appointment approval SMS
     */
    public function sendAppointmentApproval($appointment) {
        $message = $this->parseTemplate('appointment_approved', $appointment);
        return $this->sendSMS($appointment['client_phone'], $message);
    }
    
    /**
     * Send appointment rejection SMS
     */
    public function sendAppointmentRejection($appointment) {
        $message = $this->parseTemplate('appointment_rejected', $appointment);
        return $this->sendSMS($appointment['client_phone'], $message);
    }
    
    /**
     * Send appointment reschedule SMS
     */
    public function sendAppointmentReschedule($appointment) {
        $message = $this->parseTemplate('appointment_rescheduled', $appointment);
        return $this->sendSMS($appointment['client_phone'], $message);
    }
    
    /**
     * Parse SMS template
     */
    private function parseTemplate($template_name, $data) {
        $template = SMS_TEMPLATES[$template_name];
        
        $replacements = [
            '{client_name}' => $data['client_name'] ?? '',
            '{appointment_date}' => date('F j, Y', strtotime($data['appointment_date'] ?? '')),
            '{appointment_time}' => date('g:i A', strtotime($data['appointment_time'] ?? '')),
            '{location}' => $data['location'] ?? '',
            '{purpose}' => $data['purpose'] ?? ''
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    /**
     * Log SMS attempt to database
     */
    private function logSMSAttempt($appointment_id, $phone_number, $message, $success, $response_message = '') {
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
            $stmt = $this->conn->prepare("INSERT INTO sms_logs (appointment_id, sms_type, phone_number, message, success, response_message) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssis", $appointment_id, $sms_type, $phone_number, $message, $success, $response_message);
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error logging SMS attempt: " . $e->getMessage());
        }
    }
}
?>