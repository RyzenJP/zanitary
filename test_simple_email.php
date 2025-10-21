<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';
require_once 'includes/SimpleEmailService.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $emailService = new SimpleEmailService($conn);
        
        switch ($action) {
            case 'test_config':
                $result = $emailService->testConfiguration();
                $message = $result['success'] ? 'Email configuration is ready!' : 'Configuration issue: ' . $result['message'];
                break;
                
            case 'test_simple_email':
                $result = $emailService->sendEmail(
                    'client888@gmail.com',
                    'Test Simple Email Service',
                    '<h2>✅ Simple Email Service Working!</h2><p>This is a test email using the SimpleEmailService.</p><p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>'
                );
                $message = $result['success'] ? 'Test email sent successfully!' : 'Failed: ' . $result['message'];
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Simple Email Service | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill text-primary"></i> Test Simple Email Service</h1>
        <p class="text-muted">Test the SimpleEmailService (no PHPMailer required)</p>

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
                        <h5><i class="bi bi-gear"></i> Simple Email Service Configuration</h5>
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
                        
                        <div class="alert alert-info">
                            <strong>Note:</strong> SimpleEmailService is a lightweight email service that doesn't require PHPMailer. It logs emails to the database and can be extended to use Gmail API or other email services.
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-play-circle"></i> Test Simple Email Service</h5>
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
                                    <input type="hidden" name="action" value="test_simple_email">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="bi bi-envelope"></i> Test Simple Email
                                    </button>
                                </form>
                                <small class="text-muted">Send test email to client888@gmail.com</small>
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
                        <h5><i class="bi bi-info-circle"></i> Simple Email Service Features</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle text-success"></i> No PHPMailer Required</li>
                            <li><i class="bi bi-check-circle text-success"></i> Database Logging</li>
                            <li><i class="bi bi-check-circle text-success"></i> Beautiful HTML Templates</li>
                            <li><i class="bi bi-check-circle text-success"></i> Appointment Notifications</li>
                            <li><i class="bi bi-check-circle text-success"></i> Error Handling</li>
                            <li><i class="bi bi-check-circle text-success"></i> Easy to Extend</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-lightbulb"></i> How It Works</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Admin Updates Status:</strong> Approve/Reject/Reschedule appointment</li>
                            <li><strong>SimpleEmailService Called:</strong> Service processes the request</li>
                            <li><strong>Email Logged:</strong> Email attempt logged to database</li>
                            <li><strong>Ready for Extension:</strong> Can be extended to use Gmail API</li>
                        </ol>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-tools"></i> Next Steps</h5>
                    </div>
                    <div class="card-body">
                        <p class="small">To make emails actually send:</p>
                        <ul class="small">
                            <li>Integrate Gmail API</li>
                            <li>Use SMTP with cURL</li>
                            <li>Use third-party email service</li>
                            <li>Configure local SMTP server</li>
                        </ul>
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
