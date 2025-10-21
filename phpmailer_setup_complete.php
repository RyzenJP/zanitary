<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gmail = $_POST['gmail'] ?? '';
    $app_password = $_POST['app_password'] ?? '';
    
    if (empty($gmail) || empty($app_password)) {
        $error = 'Please fill in both Gmail and App Password';
    } else {
        // Update the Gmail configuration file
        $configFile = __DIR__ . '/config/gmail_config.php';
        $configContent = file_get_contents($configFile);
        
        // Update Gmail credentials
        $configContent = preg_replace("/define\('GMAIL_USERNAME', '.*?'\);/", "define('GMAIL_USERNAME', '$gmail');", $configContent);
        $configContent = preg_replace("/define\('GMAIL_APP_PASSWORD', '.*?'\);/", "define('GMAIL_APP_PASSWORD', '$app_password');", $configContent);
        
        if (file_put_contents($configFile, $configContent)) {
            $message = 'Gmail credentials updated successfully!';
            
            // Test the PHPMailer integration immediately
            try {
                require_once 'config/gmail_config.php';
                require_once 'includes/GmailAppointmentHandler.php';
                require_once 'db.php';
                
                $gmailHandler = new GmailAppointmentHandler($conn);
                
                // Test with a real client email
                $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $testResult = $gmailHandler->sendApprovalNotification($appointment['appointment_id']);
                    
                    if ($testResult['success']) {
                        $message .= ' Test appointment approval email sent successfully to ' . $appointment['email'] . '! Check the client\'s Gmail inbox.';
                    } else {
                        $message .= ' PHPMailer test failed: ' . $testResult['message'];
                    }
                } else {
                    $message .= ' PHPMailer configured but no appointments with Gmail clients found for testing.';
                }
            } catch (Exception $e) {
                $message .= ' PHPMailer error: ' . $e->getMessage();
            }
        } else {
            $error = 'Failed to update Gmail configuration file. Check file permissions.';
        }
    }
}

// Load current values
require_once 'config/gmail_config.php';
$current_gmail = GMAIL_USERNAME;
$current_app_password = GMAIL_APP_PASSWORD;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete PHPMailer Setup | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1><i class="bi bi-envelope-fill"></i> Complete PHPMailer Setup</h1>
        <p class="text-muted">Configure PHPMailer to automatically send appointment notifications to clients</p>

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

        <div class="alert alert-success">
            <h6><i class="bi bi-check-circle"></i> Integration Status:</h6>
            <p class="mb-0"><strong>✅ PHPMailer is fully integrated!</strong> When you update appointment statuses in the admin panel, emails will be sent automatically to clients.</p>
        </div>

        <div class="alert alert-warning">
            <h6><i class="bi bi-exclamation-triangle"></i> Before You Start:</h6>
            <ol class="mb-0">
                <li><strong>Enable 2-Factor Authentication</strong> on your Gmail account</li>
                <li><strong>Generate App Password</strong> from <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                <li><strong>Select "Mail"</strong> and your device</li>
                <li><strong>Copy the 16-character password</strong> (no spaces)</li>
            </ol>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-gear"></i> Gmail Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="gmail" class="form-label">Your Gmail Address</label>
                                <input type="email" class="form-control" id="gmail" name="gmail" 
                                       value="<?php echo htmlspecialchars($current_gmail); ?>" 
                                       placeholder="your-gmail@gmail.com" required>
                                <div class="form-text">This Gmail will send appointment notifications to clients</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="app_password" class="form-label">Gmail App Password</label>
                                <input type="password" class="form-control" id="app_password" name="app_password" 
                                       value="<?php echo htmlspecialchars($current_app_password); ?>" 
                                       placeholder="16-character app password" required>
                                <div class="form-text">
                                    <strong>Get App Password:</strong>
                                    <a href="https://myaccount.google.com/apppasswords" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-box-arrow-up-right"></i> Open Google App Passwords
                                    </a>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-save"></i> Save & Test PHPMailer Integration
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
                        <p><strong>PHPMailer:</strong> ✅ Installed</p>
                        <p><strong>Gmail Enabled:</strong> <?php echo GMAIL_ENABLED ? 'Yes' : 'No'; ?></p>
                        <p><strong>Gmail Address:</strong> <?php echo $current_gmail; ?></p>
                        <p><strong>App Password:</strong> <?php echo $current_app_password === 'your-app-password' ? 'Not Set' : 'Configured'; ?></p>
                        <p><strong>SMTP Host:</strong> <?php echo GMAIL_SMTP_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo GMAIL_SMTP_PORT; ?></p>
                        
                        <?php if ($current_app_password === 'your-app-password'): ?>
                            <div class="alert alert-warning">
                                <small><strong>Action Required:</strong> Configure Gmail credentials to send notifications!</small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <small><strong>Ready:</strong> PHPMailer is ready to send appointment notifications!</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-list"></i> Automatic Integration</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>PHPMailer automatically sends emails when you:</strong></p>
                        <ul class="list-unstyled">
                            <li>✅ <strong>Approve</strong> appointment requests</li>
                            <li>✅ <strong>Reject</strong> appointment requests</li>
                            <li>✅ <strong>Reschedule</strong> appointment requests</li>
                        </ul>
                        <p class="text-muted"><small>All appointment status updates in the admin panel will automatically send Gmail notifications to clients.</small></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-check-circle"></i> How It Works</h5>
                </div>
                <div class="card-body">
                    <ol>
                        <li><strong>Configure Gmail:</strong> Enter your Gmail and App Password above</li>
                        <li><strong>Test PHPMailer:</strong> System will automatically send a test appointment approval email</li>
                        <li><strong>Update Appointments:</strong> Go to admin panel and update appointment statuses</li>
                        <li><strong>Automatic Emails:</strong> PHPMailer automatically sends Gmail notifications to clients</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="test_phpmailer_appointments.php" class="btn btn-info">
                <i class="bi bi-envelope"></i> Test Appointment Notifications
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
