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
                require_once 'includes/GmailService.php';
                require_once 'db.php';
                
                $gmailService = new GmailService($conn);
                
                // Test with a simple email first
                $testResult = $gmailService->sendEmail(
                    'client888@gmail.com', // Test client email
                    'Test Gmail Notification - PHPMailer Working!',
                    '<h2>✅ PHPMailer is Working!</h2><p>This is a test email to verify Gmail notifications are working properly.</p><p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>'
                );
                
                if ($testResult['success']) {
                    $message .= ' ✅ Test email sent successfully to client888@gmail.com! Check the inbox.';
                    
                    // Now test with appointment notification
                    require_once 'includes/GmailAppointmentHandler.php';
                    $gmailHandler = new GmailAppointmentHandler($conn);
                    
                    // Test with a real appointment
                    $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                    if ($result && $result->num_rows > 0) {
                        $appointment = mysqli_fetch_assoc($result);
                        $appointmentResult = $gmailHandler->sendApprovalNotification($appointment['appointment_id']);
                        
                        if ($appointmentResult['success']) {
                            $message .= ' ✅ Appointment notification test sent to ' . $appointment['email'] . '!';
                        } else {
                            $message .= ' ⚠️ Appointment test failed: ' . $appointmentResult['message'];
                        }
                    }
                } else {
                    $error = '❌ Gmail test failed: ' . $testResult['message'];
                }
            } catch (Exception $e) {
                $error = '❌ Gmail error: ' . $e->getMessage();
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
    <title>Fix PHPMailer NOW | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .step-card {
            border-left: 4px solid #dc3545;
            margin-bottom: 20px;
        }
        .step-number {
            background: #dc3545;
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
        .critical-alert {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h1><i class="bi bi-exclamation-triangle-fill text-danger"></i> Fix PHPMailer NOW</h1>
                <p class="text-muted">PHPMailer is not working - clients are not receiving email notifications</p>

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

                <div class="alert critical-alert">
                    <h4><i class="bi bi-exclamation-triangle-fill"></i> CRITICAL ISSUE</h4>
                    <p class="mb-0"><strong>PHPMailer is not working because Gmail App Password is not configured!</strong></p>
                    <p class="mb-0">Current App Password: <code><?php echo $current_app_password; ?></code> (This is wrong!)</p>
                </div>

                <!-- Setup Steps -->
                <div class="card step-card">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="bi bi-list-ol"></i> URGENT: Fix Gmail App Password</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">1</span>
                            <div>
                                <h6>Enable 2-Factor Authentication</h6>
                                <p class="mb-0">Go to your Gmail account and enable 2-Factor Authentication</p>
                                <a href="https://myaccount.google.com/security" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                    <i class="bi bi-box-arrow-up-right"></i> Open Gmail Security
                                </a>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">2</span>
                            <div>
                                <h6>Generate App Password</h6>
                                <p class="mb-0">Visit Google App Passwords and generate a new app password for "Mail"</p>
                                <a href="https://myaccount.google.com/apppasswords" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                    <i class="bi bi-box-arrow-up-right"></i> Open App Passwords
                                </a>
                            </div>
                        </div>
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">3</span>
                            <div>
                                <h6>Copy 16-Character Password</h6>
                                <p class="mb-0">Copy the 16-character password (no spaces) and paste it below</p>
                                <div class="alert alert-info mt-2">
                                    <small><strong>Example:</strong> abcd efgh ijkl mnop (remove spaces: abcdefghijklmnop)</small>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start">
                            <span class="step-number">4</span>
                            <div>
                                <h6>Test & Verify</h6>
                                <p class="mb-0">Save the configuration and test with real client emails</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gmail Configuration Form -->
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="bi bi-gear"></i> Gmail Configuration - FIX NOW</h5>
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
                                <label for="app_password" class="form-label">Gmail App Password (16 characters)</label>
                                <input type="password" class="form-control" id="app_password" name="app_password" 
                                       value="<?php echo htmlspecialchars($current_app_password); ?>" 
                                       placeholder="abcdefghijklmnop" required>
                                <div class="form-text">
                                    <strong>Current (WRONG):</strong> <code><?php echo $current_app_password; ?></code><br>
                                    <strong>Should be:</strong> 16-character password from Google App Passwords
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-danger btn-lg">
                                <i class="bi bi-save"></i> FIX Gmail Configuration & Test
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="bi bi-exclamation-triangle"></i> Current Status</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Gmail Enabled:</strong> 
                            <span class="badge bg-<?php echo GMAIL_ENABLED ? 'success' : 'danger'; ?>">
                                <?php echo GMAIL_ENABLED ? 'Yes' : 'No'; ?>
                            </span>
                        </p>
                        <p><strong>Gmail Address:</strong> <?php echo $current_gmail; ?></p>
                        <p><strong>App Password:</strong> 
                            <span class="badge bg-danger">
                                NOT CONFIGURED
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong> <?php echo GMAIL_SMTP_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo GMAIL_SMTP_PORT; ?></p>
                        
                        <div class="alert alert-danger">
                            <small><strong>PROBLEM:</strong> App Password is set to Gmail address instead of 16-character password!</small>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-people"></i> Clients Waiting for Notifications</h5>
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
                        <p class="text-muted"><small>These clients are NOT receiving notifications because PHPMailer is not working.</small></p>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-check-circle"></i> What Happens After Fix</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Configure Gmail:</strong> Enter correct 16-character App Password</li>
                            <li><strong>Test Email:</strong> System will send test email to client888@gmail.com</li>
                            <li><strong>Test Appointment:</strong> System will send appointment notification test</li>
                            <li><strong>Clients Receive:</strong> Beautiful Gmail notifications when you update statuses</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="test_gmail_simple.php" class="btn btn-info">
                <i class="bi bi-envelope"></i> Test Gmail Notifications
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
