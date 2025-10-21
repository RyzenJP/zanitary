<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_POST && isset($_POST['setup_sms'])) {
    $twilio_sid = $_POST['twilio_sid'] ?? '';
    $twilio_token = $_POST['twilio_token'] ?? '';
    $twilio_phone = $_POST['twilio_phone'] ?? '';
    
    if (empty($twilio_sid) || empty($twilio_token) || empty($twilio_phone)) {
        $error = 'Please fill in all Twilio credentials';
    } else {
        // Update the config file
        $configContent = "<?php
// SMS Configuration for Twilio
// You can also use other SMS services like Vonage, MessageBird, etc.

// Twilio Configuration
define('TWILIO_ACCOUNT_SID', '{$twilio_sid}');
define('TWILIO_AUTH_TOKEN', '{$twilio_token}');
define('TWILIO_PHONE_NUMBER', '{$twilio_phone}'); // Must include country code (+1234567890)

// Alternative: Vonage (formerly Nexmo) Configuration
define('VONAGE_API_KEY', 'your_vonage_api_key_here');
define('VONAGE_API_SECRET', 'your_vonage_api_secret_here');
define('VONAGE_PHONE_NUMBER', 'your_vonage_phone_number_here');

// SMS Service Selection (twilio, vonage, or custom)
define('SMS_SERVICE', 'twilio');

// SMS Templates
define('SMS_TEMPLATES', [
    'appointment_approved' => 'Your appointment request has been APPROVED. Date: {date}, Time: {time}. Please arrive 10 minutes early. Thank you!',
    'appointment_rejected' => 'Your appointment request has been REJECTED. Reason: {reason}. Please contact us for assistance.',
    'appointment_rescheduled' => 'Your appointment has been RESCHEDULED. New Date: {new_date}, New Time: {new_time}. Please confirm by replying YES.',
    'appointment_reminder' => 'Reminder: You have an appointment tomorrow at {time}. Location: {location}. Please confirm attendance.',
    'appointment_cancelled' => 'Your appointment has been CANCELLED. Please reschedule at your convenience.'
]);

// SMS Settings
define('SMS_ENABLED', true); // Set to false to disable SMS
define('SMS_DEBUG', false); // Set to false for production (sends real SMS)
define('SMS_COUNTRY_CODE', '+63'); // Default country code for Philippines

// Production SMS Settings (for real SMS sending)
define('SMS_PRODUCTION_MODE', true); // Enable production mode
define('SMS_FALLBACK_EMAIL', true); // Send email if SMS fails
define('SMS_RETRY_ATTEMPTS', 3); // Number of retry attempts
define('SMS_RETRY_DELAY', 5); // Delay between retries in seconds
?>";
        
        if (file_put_contents('config/sms_config.php', $configContent)) {
            $message = 'SMS credentials updated successfully! SMS notifications are now enabled.';
        } else {
            $error = 'Failed to update SMS configuration file. Please check file permissions.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Setup | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-chat-dots"></i> SMS Configuration Setup</h1>
        <p class="text-muted">Configure your SMS service to send real notifications to clients</p>
        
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
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-gear"></i> Twilio SMS Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="twilio_sid" class="form-label">Twilio Account SID</label>
                                <input type="text" class="form-control" id="twilio_sid" name="twilio_sid" 
                                       placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" required>
                                <div class="form-text">Get this from your Twilio Console Dashboard</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="twilio_token" class="form-label">Twilio Auth Token</label>
                                <input type="password" class="form-control" id="twilio_token" name="twilio_token" 
                                       placeholder="Your Twilio Auth Token" required>
                                <div class="form-text">Get this from your Twilio Console Dashboard</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="twilio_phone" class="form-label">Twilio Phone Number</label>
                                <input type="text" class="form-control" id="twilio_phone" name="twilio_phone" 
                                       placeholder="+1234567890" required>
                                <div class="form-text">Your Twilio phone number (must include country code)</div>
                            </div>
                            
                            <button type="submit" name="setup_sms" class="btn btn-primary">
                                <i class="bi bi-save"></i> Save SMS Configuration
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6><i class="bi bi-info-circle"></i> How to Get Twilio Credentials</h6>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>Sign up at <a href="https://twilio.com" target="_blank">twilio.com</a></li>
                            <li>Go to your Console Dashboard</li>
                            <li>Find your Account SID and Auth Token</li>
                            <li>Buy a phone number from Twilio</li>
                            <li>Enter the credentials above</li>
                        </ol>
                        
                        <div class="alert alert-info mt-3">
                            <small>
                                <strong>Note:</strong> Twilio offers free trial credits for testing. 
                                Real SMS messages will be sent once configured.
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h6><i class="bi bi-test-tube"></i> Test SMS</h6>
                    </div>
                    <div class="card-body">
                        <p>After configuring, test your SMS system:</p>
                        <a href="test_sms_service.php" class="btn btn-success btn-sm">
                            <i class="bi bi-send"></i> Test SMS Service
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="alert alert-warning">
                <h6><i class="bi bi-exclamation-triangle"></i> Important Notes:</h6>
                <ul class="mb-0">
                    <li>SMS messages will be sent to client phone numbers from your database</li>
                    <li>Phone numbers will be automatically formatted with +63 country code</li>
                    <li>All SMS attempts are logged for monitoring</li>
                    <li>Test thoroughly before going live</li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
