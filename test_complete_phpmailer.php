<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config/gmail_config.php';
require_once 'includes/GmailAppointmentHandler.php';
require_once 'db.php';

$message = '';
$error = '';

if ($_POST && isset($_POST['send_test'])) {
    $appointmentId = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if (empty($appointmentId) || empty($action)) {
        $error = 'Please fill in appointment ID and select action';
    } else {
        try {
            $gmailHandler = new GmailAppointmentHandler($conn);
            
            // Get appointment details first
            $appointment = $gmailHandler->testEmailRetrieval($appointmentId);
            if (!$appointment['success']) {
                $error = 'Appointment not found or no email address: ' . $appointment['message'];
            } else {
                // Send Gmail notification based on action
                switch ($action) {
                    case 'approve':
                        $result = $gmailHandler->sendApprovalNotification($appointmentId);
                        break;
                    case 'reject':
                        $reason = $_POST['rejection_reason'] ?? 'No reason provided';
                        $result = $gmailHandler->sendRejectionNotification($appointmentId, $reason);
                        break;
                    case 'reschedule':
                        $newDate = $_POST['new_date'] ?? '';
                        $newTime = $_POST['new_time'] ?? '';
                        if (empty($newDate) || empty($newTime)) {
                            $error = 'Please provide new date and time for reschedule';
                            break;
                        }
                        $result = $gmailHandler->sendRescheduleNotification($appointmentId, $newDate, $newTime);
                        break;
                    default:
                        $error = 'Invalid action selected';
                        break;
                }
                
                if (isset($result) && $result['success']) {
                    $message = '✅ PHPMailer appointment notification sent successfully!<br>';
                    $message .= 'Message: ' . $result['message'] . '<br>';
                    $message .= 'To: ' . $result['to'] . '<br>';
                    $message .= 'Subject: ' . $result['subject'] . '<br>';
                    $message .= '<br><strong>Check the client\'s Gmail inbox for the appointment notification!</strong>';
                } elseif (isset($result)) {
                    $error = '❌ PHPMailer appointment notification failed: ' . $result['message'];
                }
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
    <title>Test Complete PHPMailer Integration | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill"></i> Test Complete PHPMailer Integration</h1>
        <p class="text-muted">Test PHPMailer Gmail notifications for appointment status updates</p>
        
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
            <h6><i class="bi bi-info-circle"></i> PHPMailer Status:</h6>
            <p><strong>PHPMailer:</strong> ✅ Installed and Ready</p>
            <p><strong>Gmail Enabled:</strong> <?php echo GMAIL_ENABLED ? 'Yes' : 'No'; ?></p>
            <p><strong>Gmail Address:</strong> <?php echo GMAIL_USERNAME; ?></p>
            <p><strong>App Password:</strong> <?php echo GMAIL_APP_PASSWORD === 'your-app-password' ? 'Not Set' : 'Configured'; ?></p>
            
            <?php if (GMAIL_APP_PASSWORD === 'your-app-password'): ?>
                <div class="alert alert-warning mt-2">
                    <strong>Action Required:</strong> <a href="phpmailer_setup_complete.php">Configure Gmail credentials</a> first!
                </div>
            <?php endif; ?>
        </div>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-calendar-event"></i> Send PHPMailer Appointment Notification</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="appointment_id" class="form-label">Appointment ID</label>
                                        <input type="number" class="form-control" id="appointment_id" name="appointment_id" 
                                               placeholder="8" required>
                                        <div class="form-text">Use appointment ID 8 (client888@gmail.com)</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="action" class="form-label">Notification Type</label>
                                        <select class="form-select" id="action" name="action" required>
                                            <option value="">Select Type</option>
                                            <option value="approve">Approve Appointment</option>
                                            <option value="reject">Reject Appointment</option>
                                            <option value="reschedule">Reschedule Appointment</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3" id="rejection_reason_div" style="display: none;">
                                        <label for="rejection_reason" class="form-label">Rejection Reason</label>
                                        <input type="text" class="form-control" id="rejection_reason" name="rejection_reason" 
                                               placeholder="No available slots">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row" id="reschedule_div" style="display: none;">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="new_date" class="form-label">New Date</label>
                                        <input type="date" class="form-control" id="new_date" name="new_date">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="new_time" class="form-label">New Time</label>
                                        <input type="time" class="form-control" id="new_time" name="new_time">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="send_test" class="btn btn-success">
                                <i class="bi bi-send"></i> Send PHPMailer Appointment Notification
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-list"></i> Available Appointments</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $result = mysqli_query($conn, "SELECT a.appointment_id, c.name, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email IS NOT NULL AND c.email != '' LIMIT 5");
                        if ($result && $result->num_rows > 0) {
                            echo "<ul class='list-unstyled'>";
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo "<li><strong>ID {$row['appointment_id']}:</strong> {$row['name']}<br><small class='text-muted'>{$row['email']}</small></li><br>";
                            }
                            echo "</ul>";
                        } else {
                            echo "<p class='text-muted'>No appointments with client emails found</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-list"></i> Recent Gmail Logs</h5>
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
                            $subject = substr($row['subject'], 0, 40) . '...';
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
                        echo "<p class='text-muted'>No Gmail logs found yet.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="phpmailer_setup_complete.php" class="btn btn-warning">
                <i class="bi bi-gear"></i> Setup PHPMailer Gmail
            </a>
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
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
