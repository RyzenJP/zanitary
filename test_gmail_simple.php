<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_email'])) {
    try {
        require_once 'config/gmail_config.php';
        require_once 'includes/GmailService.php';
        require_once 'db.php';
        
        $gmailService = new GmailService($conn);
        
        // Test with a simple email
        $testResult = $gmailService->sendEmail(
            'client888@gmail.com', // Test client email
            'Test Gmail Notification',
            '<h2>Test Email from Sanitary System</h2><p>This is a test email to verify Gmail notifications are working.</p>'
        );
        
        if ($testResult['success']) {
            $message = '✅ Test email sent successfully to client888@gmail.com! Check the inbox.';
        } else {
            $error = '❌ Test email failed: ' . $testResult['message'];
        }
    } catch (Exception $e) {
        $error = '❌ Error: ' . $e->getMessage();
    }
}

// Load current Gmail status
require_once 'config/gmail_config.php';
$current_gmail = GMAIL_USERNAME;
$current_app_password = GMAIL_APP_PASSWORD;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Gmail Notifications | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill text-primary"></i> Test Gmail Notifications</h1>
        <p class="text-muted">Test if Gmail notifications are working for clients</p>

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
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-gear"></i> Current Gmail Configuration</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Gmail Address:</strong> <?php echo $current_gmail; ?></p>
                        <p><strong>App Password:</strong> 
                            <span class="badge bg-<?php echo $current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com' ? 'danger' : 'success'; ?>">
                                <?php echo $current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com' ? 'Not Configured' : 'Configured'; ?>
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong> <?php echo GMAIL_SMTP_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo GMAIL_SMTP_PORT; ?></p>
                        
                        <?php if ($current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com'): ?>
                            <div class="alert alert-danger">
                                <strong>Action Required:</strong> Gmail App Password is not configured! 
                                <a href="setup_gmail_notifications.php" class="btn btn-sm btn-warning">Configure Now</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <strong>Ready:</strong> Gmail is configured and ready to send notifications!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-envelope"></i> Test Gmail Notification</h5>
                    </div>
                    <div class="card-body">
                        <p>Send a test email to verify Gmail notifications are working:</p>
                        
                        <?php if ($current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com'): ?>
                            <div class="alert alert-warning">
                                <strong>Cannot Test:</strong> Please configure Gmail App Password first.
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <button type="submit" name="test_email" class="btn btn-success btn-lg">
                                    <i class="bi bi-send"></i> Send Test Email to client888@gmail.com
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle"></i> How It Works</h5>
                </div>
                <div class="card-body">
                    <ol>
                        <li><strong>Configure Gmail:</strong> Set up your Gmail App Password in the configuration</li>
                        <li><strong>Update Appointment Status:</strong> Go to admin panel and approve/reject/reschedule appointments</li>
                        <li><strong>Automatic Notification:</strong> System automatically sends Gmail notification to client</li>
                        <li><strong>Client Receives:</strong> Beautiful HTML email with appointment details and admin feedback</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="setup_gmail_notifications.php" class="btn btn-warning">
                <i class="bi bi-gear"></i> Setup Gmail Configuration
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
