<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';
require_once 'phpmailer_config.php';
require_once 'includes/PHPMailerService.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $phpmailerService = new PHPMailerService($conn);
        
        switch ($action) {
            case 'test_approval':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $phpmailerService->sendAppointmentApproval($appointment['appointment_id']);
                    $message = $emailResult['success'] ? 'Appointment approval email sent successfully to ' . $appointment['email'] . '!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments with Gmail clients found for testing';
                }
                break;
                
            case 'test_rejection':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $phpmailerService->sendAppointmentRejection($appointment['appointment_id'], 'Test rejection reason');
                    $message = $emailResult['success'] ? 'Appointment rejection email sent successfully to ' . $appointment['email'] . '!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments with Gmail clients found for testing';
                }
                break;
                
            case 'test_reschedule':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $phpmailerService->sendAppointmentReschedule($appointment['appointment_id'], '2024-01-15', '10:00:00');
                    $message = $emailResult['success'] ? 'Appointment reschedule email sent successfully to ' . $appointment['email'] . '!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments with Gmail clients found for testing';
                }
                break;
        }
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get appointment statistics
$totalAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];
$gmailAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com'")->fetch_assoc()['count'];
$recentAppointments = $conn->query("SELECT a.*, c.email, c.name as client_name FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' ORDER BY a.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Appointment Email Notifications | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-calendar-check text-primary"></i> Test Appointment Email Notifications</h1>
        <p class="text-muted">Test if appointment email notifications are working for Gmail clients</p>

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
                        <h5><i class="bi bi-gear"></i> Current Gmail Configuration</h5>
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
                        
                        <?php if (MAIL_PASSWORD === 'your-app-password'): ?>
                            <div class="alert alert-danger">
                                <strong>Action Required:</strong> Gmail App Password is not configured! 
                                <a href="fix_appointment_emails.php" class="btn btn-sm btn-warning">Configure Now</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <strong>Ready:</strong> Gmail is configured and ready to send appointment notifications!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-envelope"></i> Test Appointment Email Notifications</h5>
                    </div>
                    <div class="card-body">
                        <p>Test the three types of appointment email notifications:</p>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_approval">
                                    <button type="submit" class="btn btn-success w-100" <?php echo MAIL_PASSWORD === 'your-app-password' ? 'disabled' : ''; ?>>
                                        <i class="bi bi-check-circle"></i> Test Approval Email
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment approval notification</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_rejection">
                                    <button type="submit" class="btn btn-danger w-100" <?php echo MAIL_PASSWORD === 'your-app-password' ? 'disabled' : ''; ?>>
                                        <i class="bi bi-x-circle"></i> Test Rejection Email
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment rejection notification</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_reschedule">
                                    <button type="submit" class="btn btn-warning w-100" <?php echo MAIL_PASSWORD === 'your-app-password' ? 'disabled' : ''; ?>>
                                        <i class="bi bi-calendar-week"></i> Test Reschedule Email
                                    </button>
                                </form>
                                <small class="text-muted">Test appointment reschedule notification</small>
                            </div>
                        </div>
                        
                        <?php if (MAIL_PASSWORD === 'your-app-password'): ?>
                            <div class="alert alert-warning">
                                <strong>Cannot Test:</strong> Please configure Gmail App Password first.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-bar-chart"></i> Appointment Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary"><?php echo $totalAppointments; ?></h4>
                                <small>Total Appointments</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-success"><?php echo $gmailAppointments; ?></h4>
                                <small>Gmail Clients</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history"></i> Recent Gmail Appointments</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentAppointments)): ?>
                            <?php foreach ($recentAppointments as $appointment): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <small class="fw-bold"><?php echo htmlspecialchars($appointment['client_name']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['email']); ?></small>
                                    </div>
                                    <span class="badge bg-<?php 
                                        echo $appointment['status'] === 'approved' ? 'success' : 
                                            ($appointment['status'] === 'rejected' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted mb-0">No Gmail appointments found</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> How It Works</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Admin Updates Status:</strong> Approve/Reject/Reschedule appointment in admin panel</li>
                            <li><strong>System Triggers Email:</strong> PHPMailer service automatically called</li>
                            <li><strong>Gmail SMTP Sends:</strong> Email sent to client's Gmail address</li>
                            <li><strong>Client Receives:</strong> Beautiful HTML email with appointment details</li>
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
                <i class="bi bi-gear"></i> Fix Gmail Configuration
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
