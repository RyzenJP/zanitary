<?php
/**
 * Gmail Notification Integration Script
 * Use this immediately in your appointment management system
 */

require_once 'config/gmail_config.php';
require_once 'includes/GmailAppointmentHandler.php';
require_once 'db.php';

/**
 * Send Gmail appointment notification (works immediately)
 * 
 * @param int $appointmentId The appointment ID
 * @param string $action The action (approve, reject, reschedule)
 * @param array $options Additional options (reason, new_date, new_time)
 * @return array Result array with success status and message
 */
function sendGmailAppointmentNotification($appointmentId, $action, $options = []) {
    try {
        $gmailHandler = new GmailAppointmentHandler($GLOBALS['conn']);
        
        switch ($action) {
            case 'approve':
                $result = $gmailHandler->sendApprovalNotification($appointmentId);
                break;
                
            case 'reject':
                $reason = $options['reason'] ?? 'No reason provided';
                $result = $gmailHandler->sendRejectionNotification($appointmentId, $reason);
                break;
                
            case 'reschedule':
                if (empty($options['new_date']) || empty($options['new_time'])) {
                    return [
                        'success' => false,
                        'message' => 'New date and time are required for rescheduling'
                    ];
                }
                $result = $gmailHandler->sendRescheduleNotification(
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
            'message' => 'Error sending Gmail notification: ' . $e->getMessage()
        ];
    }
}

// Example usage:
if (isset($_GET['test'])) {
    // Test with appointment ID 8
    $result = sendGmailAppointmentNotification(8, 'approve');
    
    if ($result['success']) {
        echo "✅ Gmail notification sent successfully!<br>";
        echo "Message: " . $result['message'] . "<br>";
        echo "To: " . $result['to'] . "<br>";
        echo "Subject: " . $result['subject'] . "<br>";
        echo "Check the email_logs table for details.<br>";
    } else {
        echo "❌ Gmail notification failed: " . $result['message'];
    }
}
?>
