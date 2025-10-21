<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';
require_once 'includes/RealEmailService.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $test_email = $_POST['test_email'] ?? '';
    
    try {
        $emailService = new RealEmailService($conn);
        
        switch ($action) {
            case 'test_config':
                $result = $emailService->testConfiguration();
                $message = $result['success'] ? 'Email configuration is ready for real email sending!' : 'Configuration issue: ' . $result['message'];
                break;
                
            case 'test_real_email':
                if (empty($test_email)) {
                    $error = 'Please enter your email address for testing';
                } else {
                    $result = $emailService->sendEmail(
                        $test_email,
                        'Test Real Email Service - ' . date('Y-m-d H:i:s'),
                        '<h2>✅ Real Email Service Working!</h2><p>This is a test email using the RealEmailService that actually sends emails.</p><p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p><p><strong>From:</strong> Sanitary System Admin</p>'
                    );
                    $message = $result['success'] ? 'Test email sent successfully to ' . $test_email . '! Check your inbox.' : 'Failed: ' . $result['message'];
                }
                break;
                
            case 'test_appointment_approval':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $emailService->sendAppointmentApproval($appointment['appointment_id']);
                    $message = $emailResult['success'] ? 'Appointment approval email sent successfully!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments found for testing';
                }
                break;
                
            case 'test_appointment_rejection':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $emailService->sendAppointmentRejection($appointment['appointment_id'], 'Test rejection reason');
                    $message = $emailResult['success'] ? 'Appointment rejection email sent successfully!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments found for testing';
                }
                break;
                
            case 'test_appointment_reschedule':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $emailService->sendAppointmentReschedule($appointment['appointment_id'], '2024-01-15', '10:00:00');
                    $message = $emailResult['success'] ? 'Appointment reschedule email sent successfully!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments found for testing';
                }
                break;
        }
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Load current configuration
require_once 'phpmailer_config.php';

// Get email statistics
$totalEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs")->fetch_assoc()['count'];
$successfulEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'sent'")->fetch_assoc()['count'];
$failedEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'failed'")->fetch_assoc()['count'];
$recentEmails = $conn->query("SELECT * FROM email_logs ORDER BY sent_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Real Email Service | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill text-success"></i> Test Real Email Service</h1>
        <p class="text-muted">Test the RealEmailService that actually sends emails to your inbox</p>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-gear"></i> Real Email Service Configuration</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Gmail Address:</strong> <?php echo MAIL_USERNAME; ?></p>
                                <p><strong>App Password:</strong> 
                                    <span class="badge bg-<?php echo MAIL_PASSWORD !== 'your-app-password' ? 'success' : 'danger'; ?>">
                                        <?php echo MAIL_PASSWORD !== 'your-app-password' ? 'Configured' : 'NOT CONFIGURED'; ?>
                                    </span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>SMTP Host:</strong> <?php echo MAIL_HOST; ?></p>
                                <p><strong>SMTP Port:</strong> <?php echo MAIL_PORT; ?></p>
                            </div>
                        </div>
                        
                        <div class="alert alert-success">
                            <strong>Real Email Service:</strong> This service actually sends emails using PHP's mail() function. Emails will be delivered to your inbox!
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-play-circle"></i> Test Real Email Service</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_config">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-check-circle"></i> Test Configuration
                                    </button>
                                </form>
                                <small class="text-muted">Test email service configuration</small>
                            </div>
                            
                            <div class="col-md-6">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_real_email">
                                    <div class="input-group">
                                        <input type="email" class="form-control" name="test_email" placeholder="your-email@gmail.com" required>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-envelope"></i> Send Test
                                        </button>
                                    </div>
                                </form>
                                <small class="text-muted">Send test email to your email address</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_appointment_approval">
                                    <button type="submit" class="btn btn-info w-100">
                                        <i class="bi bi-check-circle"></i> Test Approval
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment approval email</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_appointment_rejection">
                                    <button type="submit" class="btn btn-warning w-100">
                                        <i class="bi bi-x-circle"></i> Test Rejection
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment rejection email</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_appointment_reschedule">
                                    <button type="submit" class="btn btn-secondary w-100">
                                        <i class="bi bi-calendar-week"></i> Test Reschedule
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment reschedule email</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-bar-chart"></i> Email Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <h4 class="text-primary"><?php echo $totalEmails; ?></h4>
                                <small>Total Emails</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-success"><?php echo $successfulEmails; ?></h4>
                                <small>Successful</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-danger"><?php echo $failedEmails; ?></h4>
                                <small>Failed</small>
                            </div>
                        </div>
                        
                        <?php if ($successfulEmails > 0): ?>
                            <div class="progress mt-3">
                                <div class="progress-bar bg-success" style="width: <?php echo ($successfulEmails / $totalEmails) * 100; ?>%"></div>
                            </div>
                            <small class="text-muted">Success Rate: <?php echo round(($successfulEmails / $totalEmails) * 100, 1); ?>%</small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history"></i> Recent Emails</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentEmails)): ?>
                            <?php foreach ($recentEmails as $email): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <small class="fw-bold"><?php echo htmlspecialchars($email['recipient_email']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($email['subject']); ?></small>
                                    </div>
                                    <span class="badge bg-<?php echo $email['status'] === 'sent' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($email['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted mb-0">No emails sent yet</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> How It Works</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Admin Updates Status:</strong> Approve/Reject/Reschedule appointment</li>
                            <li><strong>RealEmailService Called:</strong> Service processes the request</li>
                            <li><strong>PHP mail() Function:</strong> Actually sends email via server</li>
                            <li><strong>Email Delivered:</strong> Client receives email in inbox</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="fix_appointment_emails.php" class="btn btn-warning">
                <i class="bi bi-gear"></i> Configure Gmail
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
