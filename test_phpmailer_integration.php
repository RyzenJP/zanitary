<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';
require_once 'includes/PHPMailerService.php';

$message = '';
$error = '';
$testResults = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $phpmailerService = new PHPMailerService($conn);
        
        switch ($action) {
            case 'test_config':
                $testResults[] = $phpmailerService->testConfiguration();
                break;
                
            case 'test_simple_email':
                $result = $phpmailerService->sendEmail(
                    'client888@gmail.com',
                    'Test PHPMailer Integration',
                    '<h2>✅ PHPMailer Integration Test</h2><p>This is a test email to verify PHPMailer is working correctly.</p><p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>'
                );
                $testResults[] = $result;
                break;
                
            case 'test_appointment_approval':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $testResults[] = $phpmailerService->sendAppointmentApproval($appointment['appointment_id']);
                } else {
                    $testResults[] = ['success' => false, 'message' => 'No appointments found for testing'];
                }
                break;
                
            case 'test_appointment_rejection':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $testResults[] = $phpmailerService->sendAppointmentRejection($appointment['appointment_id'], 'Test rejection reason');
                } else {
                    $testResults[] = ['success' => false, 'message' => 'No appointments found for testing'];
                }
                break;
                
            case 'test_appointment_reschedule':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $testResults[] = $phpmailerService->sendAppointmentReschedule($appointment['appointment_id'], '2024-01-15', '10:00:00');
                } else {
                    $testResults[] = ['success' => false, 'message' => 'No appointments found for testing'];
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
    <title>PHPMailer Integration Test | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .test-card {
            border-left: 4px solid #007bff;
            margin-bottom: 20px;
        }
        .result-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        .result-error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill text-primary"></i> PHPMailer Integration Test</h1>
        <p class="text-muted">Test PHPMailer integration following YouTube tutorial best practices</p>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($testResults)): ?>
            <div class="alert alert-info">
                <h5><i class="bi bi-info-circle"></i> Test Results</h5>
                <?php foreach ($testResults as $result): ?>
                    <div class="alert <?php echo $result['success'] ? 'result-success' : 'result-error'; ?>">
                        <strong><?php echo $result['success'] ? '✅ Success' : '❌ Failed'; ?>:</strong>
                        <?php echo $result['message']; ?>
                        <?php if (isset($result['to'])): ?>
                            <br><small>Sent to: <?php echo $result['to']; ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card test-card">
                    <div class="card-header">
                        <h5><i class="bi bi-gear"></i> PHPMailer Configuration</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>SMTP Host:</strong> <?php echo MAIL_HOST; ?></p>
                                <p><strong>SMTP Port:</strong> <?php echo MAIL_PORT; ?></p>
                                <p><strong>Encryption:</strong> <?php echo MAIL_ENCRYPTION; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>From Email:</strong> <?php echo MAIL_FROM_EMAIL; ?></p>
                                <p><strong>From Name:</strong> <?php echo MAIL_FROM_NAME; ?></p>
                                <p><strong>Debug Mode:</strong> <?php echo MAIL_DEBUG > 0 ? 'Enabled' : 'Disabled'; ?></p>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <strong>Note:</strong> Make sure to configure your Gmail App Password in <code>phpmailer_config.php</code>
                        </div>
                    </div>
                </div>

                <div class="card test-card">
                    <div class="card-header">
                        <h5><i class="bi bi-play-circle"></i> Test PHPMailer Integration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="action" value="test_config">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Test Configuration
                            </button>
                        </form>
                        
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="action" value="test_simple_email">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-envelope"></i> Test Simple Email
                            </button>
                        </form>
                        
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="action" value="test_appointment_approval">
                            <button type="submit" class="btn btn-info">
                                <i class="bi bi-check-circle"></i> Test Appointment Approval
                            </button>
                        </form>
                        
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="action" value="test_appointment_rejection">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-x-circle"></i> Test Appointment Rejection
                            </button>
                        </form>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="test_appointment_reschedule">
                            <button type="submit" class="btn btn-secondary">
                                <i class="bi bi-calendar-week"></i> Test Appointment Reschedule
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Current Status</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>PHPMailer Config:</strong> 
                            <span class="badge bg-<?php echo file_exists('phpmailer_config.php') ? 'success' : 'danger'; ?>">
                                <?php echo file_exists('phpmailer_config.php') ? 'Loaded' : 'Missing'; ?>
                            </span>
                        </p>
                        <p><strong>PHPMailer Service:</strong> 
                            <span class="badge bg-<?php echo file_exists('includes/PHPMailerService.php') ? 'success' : 'danger'; ?>">
                                <?php echo file_exists('includes/PHPMailerService.php') ? 'Available' : 'Missing'; ?>
                            </span>
                        </p>
                        <p><strong>Gmail Username:</strong> <?php echo MAIL_USERNAME; ?></p>
                        <p><strong>Gmail Password:</strong> 
                            <span class="badge bg-<?php echo MAIL_PASSWORD !== 'your-app-password' ? 'success' : 'danger'; ?>">
                                <?php echo MAIL_PASSWORD !== 'your-app-password' ? 'Configured' : 'Not Set'; ?>
                            </span>
                        </p>
                        
                        <?php if (MAIL_PASSWORD === 'your-app-password'): ?>
                            <div class="alert alert-danger">
                                <strong>Action Required:</strong> Configure Gmail App Password in phpmailer_config.php
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-list-check"></i> Test Checklist</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle text-success"></i> PHPMailer Configuration</li>
                            <li><i class="bi bi-check-circle text-success"></i> Gmail SMTP Settings</li>
                            <li><i class="bi bi-check-circle text-success"></i> Email Templates</li>
                            <li><i class="bi bi-check-circle text-success"></i> Service Class</li>
                            <li><i class="bi bi-exclamation-triangle text-warning"></i> Gmail App Password</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="phpmailer_config.php" class="btn btn-warning">
                <i class="bi bi-gear"></i> Edit Configuration
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
