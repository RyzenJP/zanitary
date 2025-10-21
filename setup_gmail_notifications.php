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
            
            // Test the Gmail integration immediately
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
                        $message .= ' ✅ Test email sent successfully to ' . $appointment['email'] . '! Check the client\'s Gmail inbox.';
                    } else {
                        $message .= ' ❌ Gmail test failed: ' . $testResult['message'];
                    }
                } else {
                    $message .= ' ⚠️ Gmail configured but no appointments with Gmail clients found for testing.';
                }
            } catch (Exception $e) {
                $message .= ' ❌ Gmail error: ' . $e->getMessage();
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
    <title>Setup Gmail Notifications | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .step-card {
            border-left: 4px solid #007bff;
            margin-bottom: 20px;
        }
        .step-number {
            background: #007bff;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h1><i class="bi bi-envelope-fill text-primary"></i> Setup Gmail Notifications</h1>
                <p class="text-muted">Configure Gmail to send appointment notifications to clients automatically</p>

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

                <div class="alert alert-warning">
                    <h6><i class="bi bi-exclamation-triangle"></i> Why Clients Are Not Receiving Emails:</h6>
                    <p class="mb-0"><strong>Gmail App Password is not configured!</strong> This is why clients are not receiving appointment notifications.</p>
                </div>

                <!-- Setup Steps -->
                <div class="card step-card">
                    <div class="card-header">
                        <h5><i class="bi bi-list-ol"></i> Setup Steps</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">1</span>
                            <div>
                                <h6>Enable 2-Factor Authentication</h6>
                                <p class="mb-0">Go to your Gmail account settings and enable 2-Factor Authentication</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">2</span>
                            <div>
                                <h6>Generate App Password</h6>
                                <p class="mb-0">Visit <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a> and generate a new app password for "Mail"</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">3</span>
                            <div>
                                <h6>Copy 16-Character Password</h6>
                                <p class="mb-0">Copy the 16-character password (no spaces) and paste it below</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-start">
                            <span class="step-number">4</span>
                            <div>
                                <h6>Test Configuration</h6>
                                <p class="mb-0">Save the configuration and test with a real client email</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gmail Configuration Form -->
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
                                <div class="form-text">This Gmail will send notifications to clients</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="app_password" class="form-label">Gmail App Password</label>
                                <input type="password" class="form-control" id="app_password" name="app_password" 
                                       value="<?php echo htmlspecialchars($current_app_password); ?>" 
                                       placeholder="16-character app password" required>
                                <div class="form-text">
                                    <strong>Get App Password:</strong>
                                    <a href="https://myaccount.google.com/apppasswords" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="bi bi-box-arrow-up-right"></i> Open Google App Passwords
                                    </a>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-save"></i> Save & Test Gmail Configuration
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
                        <p><strong>Gmail Enabled:</strong> 
                            <span class="badge bg-<?php echo GMAIL_ENABLED ? 'success' : 'danger'; ?>">
                                <?php echo GMAIL_ENABLED ? 'Yes' : 'No'; ?>
                            </span>
                        </p>
                        <p><strong>Gmail Address:</strong> <?php echo $current_gmail; ?></p>
                        <p><strong>App Password:</strong> 
                            <span class="badge bg-<?php echo $current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com' ? 'danger' : 'success'; ?>">
                                <?php echo $current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com' ? 'Not Set' : 'Configured'; ?>
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong> <?php echo GMAIL_SMTP_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo GMAIL_SMTP_PORT; ?></p>
                        
                        <?php if ($current_app_password === 'your-app-password' || $current_app_password === 'britaniarj5@gmail.com'): ?>
                            <div class="alert alert-danger">
                                <small><strong>Action Required:</strong> Configure Gmail App Password to send notifications!</small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <small><strong>Ready:</strong> Gmail is configured and ready to send notifications!</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-people"></i> Clients Ready for Notifications</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Clients with Gmail addresses:</strong></p>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-envelope text-primary"></i> client888@gmail.com</li>
                            <li><i class="bi bi-envelope text-primary"></i> client355@gmail.com</li>
                            <li><i class="bi bi-envelope text-primary"></i> fclient23@gmail.com</li>
                            <li><i class="bi bi-envelope text-primary"></i> nicole123@gmail.com</li>
                            <li><i class="bi bi-envelope text-primary"></i> And more...</li>
                        </ul>
                        <p class="text-muted"><small>These clients will receive Gmail notifications when you update their appointment statuses.</small></p>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-check-circle"></i> What Happens After Setup</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Configure Gmail:</strong> Enter your Gmail and App Password above</li>
                            <li><strong>Test Email:</strong> System will automatically send a test email to a client</li>
                            <li><strong>Update Appointments:</strong> Go to admin panel and update appointment statuses</li>
                            <li><strong>Clients Receive:</strong> Beautiful Gmail notifications with admin feedback</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="test_complete_phpmailer.php" class="btn btn-info">
                <i class="bi bi-envelope"></i> Test Gmail Notifications
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
