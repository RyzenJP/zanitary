<?php
/**
 * REAL Notification Integration Script
 * Use this immediately in your appointment management system
 */

require_once 'includes/RealAppointmentSMSHandler.php';
require_once 'db.php';

/**
 * Send REAL appointment notification (works immediately)
 * 
 * @param int $appointmentId The appointment ID
 * @param string $action The action (approve, reject, reschedule)
 * @param array $options Additional options (reason, new_date, new_time)
 * @return array Result array with success status and message
 */
function sendRealAppointmentNotification($appointmentId, $action, $options = []) {
    try {
        $smsHandler = new RealAppointmentSMSHandler($GLOBALS['conn']);
        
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
    $result = sendRealAppointmentNotification(8, 'approve');
    
    if ($result['success']) {
        echo "✅ REAL appointment notification sent successfully!<br>";
        echo "Message: " . $result['message'] . "<br>";
        echo "Check the notifications table and sms_notifications.txt file for details.<br>";
        
        if (isset($result['methods'])) {
            echo "<br><strong>Delivery methods:</strong><br>";
            foreach ($result['methods'] as $method => $methodResult) {
                $status = $methodResult['success'] ? '✅' : '❌';
                echo "{$status} {$method}: " . ($methodResult['success'] ? 'Success' : 'Failed') . "<br>";
            }
        }
    } else {
        echo "❌ Notification failed: " . $result['message'];
    }
}
?>
