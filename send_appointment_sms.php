<?php
/**
 * Simple SMS Integration Script
 * Use this in your existing appointment management system
 */

require_once 'includes/AppointmentSMSHandler.php';
require_once 'db.php';

/**
 * Send SMS notification for appointment action
 * 
 * @param int $appointmentId The appointment ID
 * @param string $action The action (approve, reject, reschedule)
 * @param array $options Additional options (reason, new_date, new_time)
 * @return array Result array with success status and message
 */
function sendAppointmentSMS($appointmentId, $action, $options = []) {
    try {
        $smsHandler = new AppointmentSMSHandler($GLOBALS['conn']);
        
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
            'message' => 'Error sending SMS: ' . $e->getMessage()
        ];
    }
}

// Example usage (uncomment to test):
/*
// Approve appointment
$result = sendAppointmentSMS(123, 'approve');
if ($result['success']) {
    echo "Appointment approved and SMS sent!";
} else {
    echo "SMS failed: " . $result['message'];
}

// Reject appointment
$result = sendAppointmentSMS(123, 'reject', ['reason' => 'No available slots']);
if ($result['success']) {
    echo "Appointment rejected and SMS sent!";
} else {
    echo "SMS failed: " . $result['message'];
}

// Reschedule appointment
$result = sendAppointmentSMS(123, 'reschedule', [
    'new_date' => '2025-01-15',
    'new_time' => '14:00:00'
]);
if ($result['success']) {
    echo "Appointment rescheduled and SMS sent!";
} else {
    echo "SMS failed: " . $result['message'];
}
*/
?>
