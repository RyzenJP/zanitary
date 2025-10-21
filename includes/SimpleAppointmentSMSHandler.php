<?php
require_once __DIR__ . '/SimpleSMSService.php';

class SimpleAppointmentSMSHandler {
    private $smsService;
    private $conn;
    
    public function __construct($dbConnection) {
        $this->smsService = new SimpleSMSService($dbConnection);
        $this->conn = $dbConnection;
    }
    
    public function sendApprovalNotification($appointmentId) {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientPhone = $this->getClientPhone($appointment['client_id']);
            if (!$clientPhone) {
                return ['success' => false, 'message' => 'Client phone number not found'];
            }
            
            $variables = [
                'date' => date('M d, Y', strtotime($appointment['appointment_date'])),
                'time' => date('h:i A', strtotime($appointment['appointment_time']))
            ];
            
            $result = $this->smsService->sendSMS($clientPhone, null, 'appointment_approved', $variables);
            $this->logSMSAttempt($appointmentId, 'approval', $clientPhone, $result);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending approval SMS: ' . $e->getMessage()];
        }
    }
    
    public function sendRejectionNotification($appointmentId, $reason = '') {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientPhone = $this->getClientPhone($appointment['client_id']);
            if (!$clientPhone) {
                return ['success' => false, 'message' => 'Client phone number not found'];
            }
            
            $variables = ['reason' => $reason ?: 'No reason provided'];
            $result = $this->smsService->sendSMS($clientPhone, null, 'appointment_rejected', $variables);
            $this->logSMSAttempt($appointmentId, 'rejection', $clientPhone, $result);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending rejection SMS: ' . $e->getMessage()];
        }
    }
    
    public function sendRescheduleNotification($appointmentId, $newDate, $newTime) {
        try {
            $appointment = $this->getAppointmentDetails($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $clientPhone = $this->getClientPhone($appointment['client_id']);
            if (!$clientPhone) {
                return ['success' => false, 'message' => 'Client phone number not found'];
            }
            
            $variables = [
                'new_date' => date('M d, Y', strtotime($newDate)),
                'new_time' => date('h:i A', strtotime($newTime))
            ];
            
            $result = $this->smsService->sendSMS($clientPhone, null, 'appointment_rescheduled', $variables);
            $this->logSMSAttempt($appointmentId, 'reschedule', $clientPhone, $result);
            
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error sending reschedule SMS: ' . $e->getMessage()];
        }
    }
    
    private function getAppointmentDetails($appointmentId) {
        $query = "SELECT a.*, c.name as client_name, c.contact_number 
                  FROM appointments a 
                  JOIN clients c ON a.client_id = c.client_id 
                  WHERE a.appointment_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $appointmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0 ? $result->fetch_assoc() : null;
    }
    
    private function getClientPhone($clientId) {
        $query = "SELECT contact_number FROM clients WHERE client_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $clientId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $phone = $row['contact_number'];
            
            // Clean and format phone number
            $phone = preg_replace('/[^0-9+]/', '', $phone);
            
            // If no country code, add default Philippines code
            if (!str_starts_with($phone, '+')) {
                $phone = '+63' . $phone;
            }
            
            return $phone;
        }
        
        return null;
    }
    
    private function logSMSAttempt($appointmentId, $type, $phone, $result) {
        try {
            $query = "INSERT INTO sms_logs (appointment_id, sms_type, phone_number, message, success, response_message, sent_at) 
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $message = $result['message'] ?? 'No message';
            $success = $result['success'] ? 1 : 0;
            $responseMessage = json_encode($result);
            
            $stmt->bind_param("isssss", $appointmentId, $type, $phone, $message, $success, $responseMessage);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Error logging SMS attempt: " . $e->getMessage());
        }
    }
    
    public function testPhoneRetrieval($appointmentId) {
        $appointment = $this->getAppointmentDetails($appointmentId);
        if (!$appointment) {
            return ['success' => false, 'message' => 'Appointment not found'];
        }
        
        $clientPhone = $this->getClientPhone($appointment['client_id']);
        return [
            'success' => true,
            'appointment_id' => $appointmentId,
            'client_id' => $appointment['client_id'],
            'client_name' => $appointment['client_name'],
            'phone_found' => !empty($clientPhone),
            'phone_number' => $clientPhone,
            'appointment_date' => $appointment['appointment_date'],
            'appointment_time' => $appointment['appointment_time']
        ];
    }
}
?>
