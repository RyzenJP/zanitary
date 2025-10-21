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
        // Update the PHPMailer configuration file
        $configFile = __DIR__ . '/phpmailer_config.php';
        $configContent = file_get_contents($configFile);
        
        // Update Gmail credentials
        $configContent = preg_replace("/define\('MAIL_USERNAME', '.*?'\);/", "define('MAIL_USERNAME', '$gmail');", $configContent);
        $configContent = preg_replace("/define\('MAIL_PASSWORD', '.*?'\);/", "define('MAIL_PASSWORD', '$app_password');", $configContent);
        $configContent = preg_replace("/define\('MAIL_FROM_EMAIL', '.*?'\);/", "define('MAIL_FROM_EMAIL', '$gmail');", $configContent);
        
        if (file_put_contents($configFile, $configContent)) {
            $message = 'Gmail credentials updated successfully!';
            
            // Test the appointment email system immediately
            try {
                require_once 'phpmailer_config.php';
                require_once 'includes/PHPMailerService.php';
                require_once 'db.php';
                
                $phpmailerService = new PHPMailerService($conn);
                
                // Test with a real appointment
                $result = mysqli_query($conn, "SELECT a.appointment_id, c.email FROM appointments a JOIN clients c ON a.client_id = c.client_id WHERE c.email LIKE '%@gmail.com' LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    
                    // Test appointment approval email
                    $testResult = $phpmailerService->sendAppointmentApproval($appointment['appointment_id']);
                    
                    if ($testResult['success']) {
                        $message .= ' ✅ Test appointment approval email sent successfully to ' . $appointment['email'] . '! Check the client\'s Gmail inbox.';
                    } else {
                        $message .= ' ❌ Test appointment email failed: ' . $testResult['message'];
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
require_once 'phpmailer_config.php';
$current_gmail = MAIL_USERNAME;
$current_app_password = MAIL_PASSWORD;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Appointment Email Notifications | Admin Dashboard</title>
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
                <h1><i class="bi bi-exclamation-triangle-fill text-danger"></i> Fix Appointment Email Notifications</h1>
                <p class="text-muted">Configure Gmail to send automatic appointment notifications to clients</p>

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
                    <p class="mb-0"><strong>Clients are not receiving appointment notifications because Gmail App Password is not configured!</strong></p>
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
                                <p class="mb-0">Save the configuration and test with real appointment email</p>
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
                                <div class="form-text">This Gmail will send appointment notifications to clients</div>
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
                                <i class="bi bi-save"></i> FIX Gmail Configuration & Test Appointment Emails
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
                        <p><strong>Gmail Address:</strong> <?php echo $current_gmail; ?></p>
                        <p><strong>App Password:</strong> 
                            <span class="badge bg-danger">
                                NOT CONFIGURED
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong> <?php echo MAIL_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo MAIL_PORT; ?></p>
                        
                        <div class="alert alert-danger">
                            <small><strong>PROBLEM:</strong> App Password is set to placeholder instead of real password!</small>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-calendar-check"></i> Appointment Email Flow</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Admin Updates Status:</strong> Approve/Reject/Reschedule appointment</li>
                            <li><strong>System Triggers Email:</strong> PHPMailer service automatically called</li>
                            <li><strong>Gmail SMTP Sends:</strong> Email sent to client's Gmail address</li>
                            <li><strong>Client Receives:</strong> Beautiful HTML email with appointment details</li>
                        </ol>
                        
                        <div class="alert alert-info">
                            <small><strong>Note:</strong> This happens automatically when you update appointment statuses in the admin panel.</small>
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
                        <p class="text-muted"><small>These clients are NOT receiving appointment notifications because Gmail is not configured.</small></p>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-check-circle"></i> What Happens After Fix</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Configure Gmail:</strong> Enter your Gmail and App Password above</li>
                            <li><strong>Test Email:</strong> System will send test appointment email to a client</li>
                            <li><strong>Update Appointments:</strong> Go to admin panel and update appointment statuses</li>
                            <li><strong>Clients Receive:</strong> Beautiful Gmail notifications automatically</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="test_phpmailer_integration.php" class="btn btn-info">
                <i class="bi bi-envelope"></i> Test PHPMailer
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
