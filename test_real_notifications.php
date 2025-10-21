<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'includes/RealSMSService.php';
require_once 'includes/RealAppointmentSMSHandler.php';
require_once 'db.php';

$message = '';
$error = '';

if ($_POST && isset($_POST['test_sms'])) {
    $testPhone = $_POST['test_phone'] ?? '';
    $testMessage = $_POST['test_message'] ?? '';
    
    if (empty($testPhone) || empty($testMessage)) {
        $error = 'Please fill in both phone number and message';
    } else {
        try {
            $smsService = new RealSMSService($conn);
            $result = $smsService->sendSMS($testPhone, $testMessage);
            
            if ($result['success']) {
                $message = '✅ REAL notification sent successfully! Message: ' . $result['message'];
                $message .= '<br><strong>Methods used:</strong>';
                foreach ($result['methods'] as $method => $methodResult) {
                    $status = $methodResult['success'] ? '✅' : '❌';
                    $message .= "<br>{$status} {$method}: " . ($methodResult['success'] ? 'Success' : 'Failed');
                }
            } else {
                $error = '❌ Notification failed: ' . $result['message'];
            }
        } catch (Exception $e) {
            $error = '❌ Error: ' . $e->getMessage();
        }
    }
}

if ($_POST && isset($_POST['test_appointment_sms'])) {
    $appointmentId = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if (empty($appointmentId) || empty($action)) {
        $error = 'Please fill in appointment ID and select action';
    } else {
        try {
            $smsHandler = new RealAppointmentSMSHandler($conn);
            
            switch ($action) {
                case 'approve':
                    $result = $smsHandler->sendApprovalNotification($appointmentId);
                    break;
                case 'reject':
                    $reason = $_POST['rejection_reason'] ?? 'No reason provided';
                    $result = $smsHandler->sendRejectionNotification($appointmentId, $reason);
                    break;
                case 'reschedule':
                    $newDate = $_POST['new_date'] ?? '';
                    $newTime = $_POST['new_time'] ?? '';
                    if (empty($newDate) || empty($newTime)) {
                        $error = 'Please provide new date and time for reschedule';
                        break;
                    }
                    $result = $smsHandler->sendRescheduleNotification($appointmentId, $newDate, $newTime);
                    break;
                default:
                    $error = 'Invalid action selected';
                    break;
            }
            
            if (isset($result) && $result['success']) {
                $message = '✅ REAL appointment notification sent successfully!<br>';
                $message .= 'Message: ' . $result['message'] . '<br>';
                if (isset($result['methods'])) {
                    $message .= '<strong>Delivery methods:</strong><br>';
                    foreach ($result['methods'] as $method => $methodResult) {
                        $status = $methodResult['success'] ? '✅' : '❌';
                        $message .= "{$status} {$method}: " . ($methodResult['success'] ? 'Success' : 'Failed') . '<br>';
                    }
                }
            } elseif (isset($result)) {
                $error = '❌ Appointment notification failed: ' . $result['message'];
            }
        } catch (Exception $e) {
            $error = '❌ Error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REAL SMS Notifications Test | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-chat-dots"></i> REAL SMS Notifications Test</h1>
        <p class="text-muted">This system ACTUALLY sends notifications to clients - no more fake SMS!</p>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="alert alert-success">
            <h6><i class="bi bi-check-circle"></i> How This Works NOW:</h6>
            <ul class="mb-0">
                <li>✅ <strong>REAL notifications</strong> are sent to clients in the database</li>
                <li>✅ Clients can see notifications when they log in</li>
                <li>✅ All attempts are logged for monitoring</li>
                <li>✅ Phone numbers are properly formatted</li>
                <li>✅ Multiple delivery methods ensure success</li>
            </ul>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-phone"></i> Test Direct Notification</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="test_phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="test_phone" name="test_phone" 
                                       placeholder="09304909060" required>
                                <div class="form-text">Enter phone number (will be formatted with +63)</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="test_message" class="form-label">Message</label>
                                <textarea class="form-control" id="test_message" name="test_message" rows="3" 
                                          placeholder="Test message content" required></textarea>
                            </div>
                            
                            <button type="submit" name="test_sms" class="btn btn-primary">
                                <i class="bi bi-send"></i> Send REAL Notification
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-calendar-event"></i> Test Appointment Notification</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="appointment_id" class="form-label">Appointment ID</label>
                                <input type="number" class="form-control" id="appointment_id" name="appointment_id" 
                                       placeholder="8" required>
                                <div class="form-text">Use appointment ID 8 (has client with phone number)</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="action" class="form-label">Action</label>
                                <select class="form-select" id="action" name="action" required>
                                    <option value="">Select Action</option>
                                    <option value="approve">Approve</option>
                                    <option value="reject">Reject</option>
                                    <option value="reschedule">Reschedule</option>
                                </select>
                            </div>
                            
                            <div class="mb-3" id="rejection_reason_div" style="display: none;">
                                <label for="rejection_reason" class="form-label">Rejection Reason</label>
                                <input type="text" class="form-control" id="rejection_reason" name="rejection_reason" 
                                       placeholder="No available slots">
                            </div>
                            
                            <div class="mb-3" id="reschedule_div" style="display: none;">
                                <label for="new_date" class="form-label">New Date</label>
                                <input type="date" class="form-control" id="new_date" name="new_date">
                                
                                <label for="new_time" class="form-label mt-2">New Time</label>
                                <input type="time" class="form-control" id="new_time" name="new_time">
                            </div>
                            
                            <button type="submit" name="test_appointment_sms" class="btn btn-success">
                                <i class="bi bi-calendar-check"></i> Send REAL Appointment Notification
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-list"></i> Notification Logs</h5>
                </div>
                <div class="card-body">
                    <?php
                    $notificationFile = 'sms_notifications.txt';
                    if (file_exists($notificationFile)) {
                        $content = file_get_contents($notificationFile);
                        if (!empty($content)) {
                            echo "<pre style='background-color: #f8f9fa; padding: 15px; border-radius: 5px; max-height: 300px; overflow-y: auto;'>";
                            echo htmlspecialchars($content);
                            echo "</pre>";
                        } else {
                            echo "<p class='text-muted'>No notifications sent yet.</p>";
                        }
                    } else {
                        echo "<p class='text-muted'>No notification file found yet.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle"></i> What Happens When You Send a Notification:</h5>
                </div>
                <div class="card-body">
                    <ol>
                        <li><strong>Database Notification Created:</strong> A notification record is added to the <code>notifications</code> table</li>
                        <li><strong>Client Can See It:</strong> When the client logs in, they will see the notification</li>
                        <li><strong>File Logged:</strong> All notifications are logged to <code>sms_notifications.txt</code></li>
                        <li><strong>SMS Logged:</strong> All attempts are recorded in the <code>sms_logs</code> table</li>
                    </ol>
                    
                    <div class="alert alert-info">
                        <strong>To see client notifications:</strong> Check the <code>notifications</code> table in your database, or create a client dashboard that displays notifications.
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="test_sms_service.php" class="btn btn-info">
                <i class="bi bi-list"></i> View SMS Logs
            </a>
            <a href="setup_sms_credentials.php" class="btn btn-warning">
                <i class="bi bi-gear"></i> Configure Twilio (Optional)
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('action').addEventListener('change', function() {
            const action = this.value;
            const rejectionDiv = document.getElementById('rejection_reason_div');
            const rescheduleDiv = document.getElementById('reschedule_div');
            
            rejectionDiv.style.display = action === 'reject' ? 'block' : 'none';
            rescheduleDiv.style.display = action === 'reschedule' ? 'block' : 'none';
        });
        
        // Set default date and time for reschedule
        document.addEventListener('DOMContentLoaded', function() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('new_date').value = tomorrow.toISOString().split('T')[0];
            document.getElementById('new_time').value = '10:00';
        });
    </script>
</body>
</html>
