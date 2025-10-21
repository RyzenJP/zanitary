<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config/email_config.php';
require_once 'includes/EmailService.php';
require_once 'includes/EmailAppointmentHandler.php';
require_once 'db.php';

$message = '';
$error = '';

if ($_POST && isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'] ?? '';
    $testSubject = $_POST['test_subject'] ?? '';
    $testMessage = $_POST['test_message'] ?? '';
    
    if (empty($testEmail) || empty($testSubject) || empty($testMessage)) {
        $error = 'Please fill in all fields';
    } else {
        try {
            $emailService = new EmailService($conn);
            $result = $emailService->sendEmail($testEmail, $testSubject, $testMessage);
            
            if ($result['success']) {
                $message = '✅ Email sent successfully! Message: ' . $result['message'];
            } else {
                $error = '❌ Email failed: ' . $result['message'];
            }
        } catch (Exception $e) {
            $error = '❌ Error: ' . $e->getMessage();
        }
    }
}

if ($_POST && isset($_POST['test_appointment_email'])) {
    $appointmentId = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if (empty($appointmentId) || empty($action)) {
        $error = 'Please fill in appointment ID and select action';
    } else {
        try {
            $emailHandler = new EmailAppointmentHandler($conn);
            
            switch ($action) {
                case 'approve':
                    $result = $emailHandler->sendApprovalNotification($appointmentId);
                    break;
                case 'reject':
                    $reason = $_POST['rejection_reason'] ?? 'No reason provided';
                    $result = $emailHandler->sendRejectionNotification($appointmentId, $reason);
                    break;
                case 'reschedule':
                    $newDate = $_POST['new_date'] ?? '';
                    $newTime = $_POST['new_time'] ?? '';
                    if (empty($newDate) || empty($newTime)) {
                        $error = 'Please provide new date and time for reschedule';
                        break;
                    }
                    $result = $emailHandler->sendRescheduleNotification($appointmentId, $newDate, $newTime);
                    break;
                default:
                    $error = 'Invalid action selected';
                    break;
            }
            
            if (isset($result) && $result['success']) {
                $message = '✅ Email notification sent successfully!<br>';
                $message .= 'Message: ' . $result['message'] . '<br>';
                $message .= 'To: ' . $result['to'] . '<br>';
                $message .= 'Subject: ' . $result['subject'] . '<br>';
            } elseif (isset($result)) {
                $error = '❌ Email notification failed: ' . $result['message'];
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
    <title>Email Notifications Test | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope"></i> Email Notifications Test</h1>
        <p class="text-muted">Test email notifications that will actually be sent to clients</p>
        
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
        
        <div class="alert alert-info">
            <h6><i class="bi bi-info-circle"></i> How Email Notifications Work:</h6>
            <ul class="mb-0">
                <li>✅ <strong>Real emails</strong> are sent to client email addresses</li>
                <li>✅ <strong>HTML formatted</strong> emails with professional styling</li>
                <li>✅ <strong>Email logs</strong> are recorded in the database</li>
                <li>✅ <strong>Template system</strong> for consistent messaging</li>
                <li>✅ <strong>Automatic email retrieval</strong> from client database</li>
            </ul>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-envelope"></i> Test Direct Email</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="test_email" class="form-label">Recipient Email</label>
                                <input type="email" class="form-control" id="test_email" name="test_email" 
                                       placeholder="client@example.com" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="test_subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="test_subject" name="test_subject" 
                                       placeholder="Test Email Subject" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="test_message" class="form-label">Message</label>
                                <textarea class="form-control" id="test_message" name="test_message" rows="4" 
                                          placeholder="Test email message content" required></textarea>
                            </div>
                            
                            <button type="submit" name="test_email" class="btn btn-primary">
                                <i class="bi bi-send"></i> Send Test Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-calendar-event"></i> Test Appointment Email</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="appointment_id" class="form-label">Appointment ID</label>
                                <input type="number" class="form-control" id="appointment_id" name="appointment_id" 
                                       placeholder="8" required>
                                <div class="form-text">Use appointment ID 8 (has client with email)</div>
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
                            
                            <button type="submit" name="test_appointment_email" class="btn btn-success">
                                <i class="bi bi-calendar-check"></i> Send Appointment Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-list"></i> Email Logs</h5>
                </div>
                <div class="card-body">
                    <?php
                    $result = mysqli_query($conn, "SELECT * FROM email_logs ORDER BY sent_at DESC LIMIT 10");
                    if ($result && $result->num_rows > 0) {
                        echo "<div class='table-responsive'>";
                        echo "<table class='table table-striped'>";
                        echo "<thead><tr><th>ID</th><th>Recipient</th><th>Subject</th><th>Success</th><th>Date</th></tr></thead>";
                        echo "<tbody>";
                        
                        while ($row = mysqli_fetch_assoc($result)) {
                            $success = $row['success'] ? '✅ Yes' : '❌ No';
                            $subject = substr($row['subject'], 0, 30) . '...';
                            echo "<tr>";
                            echo "<td>" . $row['id'] . "</td>";
                            echo "<td>" . $row['recipient_email'] . "</td>";
                            echo "<td>" . $subject . "</td>";
                            echo "<td>" . $success . "</td>";
                            echo "<td>" . $row['sent_at'] . "</td>";
                            echo "</tr>";
                        }
                        
                        echo "</tbody></table></div>";
                    } else {
                        echo "<p class='text-muted'>No email logs found yet.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle"></i> Email Configuration</h5>
                </div>
                <div class="card-body">
                    <p><strong>From Email:</strong> <?php echo EMAIL_FROM_ADDRESS; ?></p>
                    <p><strong>From Name:</strong> <?php echo EMAIL_FROM_NAME; ?></p>
                    <p><strong>Email Enabled:</strong> <?php echo EMAIL_ENABLED ? 'Yes' : 'No'; ?></p>
                    <p><strong>Debug Mode:</strong> <?php echo EMAIL_DEBUG ? 'Yes' : 'No'; ?></p>
                    
                    <div class="alert alert-warning">
                        <strong>Note:</strong> Make sure your server is configured to send emails. If emails are not being sent, check your server's mail configuration.
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="test_sms_service.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to SMS Test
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
