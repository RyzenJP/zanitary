<?php
/**
 * Email Notification Integration Script
 * Use this immediately in your appointment management system
 */

require_once 'config/email_config.php';
require_once 'includes/EmailAppointmentHandler.php';
require_once 'db.php';

/**
 * Send email appointment notification (works immediately)
 * 
 * @param int $appointmentId The appointment ID
 * @param string $action The action (approve, reject, reschedule)
 * @param array $options Additional options (reason, new_date, new_time)
 * @return array Result array with success status and message
 */
function sendEmailAppointmentNotification($appointmentId, $action, $options = []) {
    try {
        $emailHandler = new EmailAppointmentHandler($GLOBALS['conn']);
        
        switch ($action) {
            case 'approve':
                $result = $emailHandler->sendApprovalNotification($appointmentId);
                break;
                
            case 'reject':
                $reason = $options['reason'] ?? 'No reason provided';
                $result = $emailHandler->sendRejectionNotification($appointmentId, $reason);
                break;
                
            case 'reschedule':
                if (empty($options['new_date']) || empty($options['new_time'])) {
                    return [
                        'success' => false,
                        'message' => 'New date and time are required for rescheduling'
                    ];
                }
                $result = $emailHandler->sendRescheduleNotification(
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
            'message' => 'Error sending email notification: ' . $e->getMessage()
        ];
    }
}

// Example usage:
if (isset($_GET['test'])) {
    // Test with appointment ID 8
    $result = sendEmailAppointmentNotification(8, 'approve');
    
    if ($result['success']) {
        echo "✅ Email notification sent successfully!<br>";
        echo "Message: " . $result['message'] . "<br>";
        echo "To: " . $result['to'] . "<br>";
        echo "Subject: " . $result['subject'] . "<br>";
        echo "Check the email_logs table for details.<br>";
    } else {
        echo "❌ Email notification failed: " . $result['message'];
    }
}
?>
