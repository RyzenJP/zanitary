<?php
/**
 * Working Appointment SMS Notification
 * Use this immediately in your appointment management system
 */

require_once 'includes/SimpleAppointmentSMSHandler.php';
require_once 'db.php';

/**
 * Send appointment notification (works immediately)
 * 
 * @param int $appointmentId The appointment ID
 * @param string $action The action (approve, reject, reschedule)
 * @param array $options Additional options (reason, new_date, new_time)
 * @return array Result array with success status and message
 */
function sendAppointmentNotification($appointmentId, $action, $options = []) {
    try {
        $smsHandler = new SimpleAppointmentSMSHandler($GLOBALS['conn']);
        
        switch ($action) {
            case 'approve':
                $result = $smsHandler->sendApprovalNotification($appointmentId);
                break;
                
            case 'reject':
                $reason = $options['reason'] ?? 'No reason provided';
                $result = $smsHandler->sendRejectionNotification($appointmentId, $reason);
                break;
                
            case 'reschedule':
                if (empty($options['new_date']) || empty($options['new_time'])) {
                    return [
                        'success' => false,
                        'message' => 'New date and time are required for rescheduling'
                    ];
                }
                $result = $smsHandler->sendRescheduleNotification(
                    $appointmentId, 
                    $options['new_date'], 
                    $options['new_time']
                );
                break;
                
            default:
                return [
                    'success' => false,
                    'message' => 'Invalid action: ' . $action
                ];
        }
        
        return $result;
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error sending notification: ' . $e->getMessage()
        ];
    }
}

// Example usage:
if (isset($_GET['test'])) {
    // Test with appointment ID 8
    $result = sendAppointmentNotification(8, 'approve');
    
    if ($result['success']) {
        echo "✅ Appointment notification sent successfully!<br>";
        echo "Message: " . $result['message'] . "<br>";
        echo "Check sms_notifications.txt file for details.";
    } else {
        echo "❌ Notification failed: " . $result['message'];
    }
}
?>
