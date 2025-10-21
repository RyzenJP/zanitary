<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gmail_address = trim($_POST['gmail_address'] ?? '');
    $app_password = trim($_POST['app_password'] ?? '');
    
    if (empty($gmail_address) || empty($app_password)) {
        $error = 'Please fill in both Gmail address and App Password';
    } else {
        // Update the configuration file
        $configFile = 'phpmailer_config.php';
        $configContent = file_get_contents($configFile);
        
        // Replace the configuration values
        $configContent = preg_replace("/define\('MAIL_USERNAME', '.*?'\);/", "define('MAIL_USERNAME', '$gmail_address');", $configContent);
        $configContent = preg_replace("/define\('MAIL_PASSWORD', '.*?'\);/", "define('MAIL_PASSWORD', '$app_password');", $configContent);
        $configContent = preg_replace("/define\('MAIL_FROM_EMAIL', '.*?'\);/", "define('MAIL_FROM_EMAIL', '$gmail_address');", $configContent);
        
        if (file_put_contents($configFile, $configContent)) {
            $message = 'Gmail configuration updated successfully! You can now send real emails.';
        } else {
            $error = 'Failed to update configuration file. Please check file permissions.';
        }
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
    <title>Setup Gmail Configuration | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-gear-fill text-primary"></i> Setup Gmail Configuration</h1>
        <p class="text-muted">Configure your Gmail App Password to send real emails</p>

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
                        <h5><i class="bi bi-envelope"></i> Gmail Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="gmail_address" class="form-label">Gmail Address</label>
                                <input type="email" class="form-control" id="gmail_address" name="gmail_address" 
                                       value="<?php echo MAIL_USERNAME; ?>" required>
                                <div class="form-text">Your Gmail address (e.g., yourname@gmail.com)</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="app_password" class="form-label">Gmail App Password</label>
                                <input type="password" class="form-control" id="app_password" name="app_password" 
                                       value="<?php echo MAIL_PASSWORD !== 'your-app-password' ? MAIL_PASSWORD : ''; ?>" required>
                                <div class="form-text">16-character App Password from Google Account</div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Save Configuration
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-question-circle"></i> How to Get Gmail App Password</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li><strong>Go to Google Account:</strong> Visit <a href="https://myaccount.google.com/" target="_blank">myaccount.google.com</a></li>
                            <li><strong>Security Tab:</strong> Click on "Security" in the left sidebar</li>
                            <li><strong>2-Step Verification:</strong> Make sure 2-Step Verification is enabled</li>
                            <li><strong>App Passwords:</strong> Click on "App passwords"</li>
                            <li><strong>Select App:</strong> Choose "Mail" from the dropdown</li>
                            <li><strong>Select Device:</strong> Choose "Other" and type "Sanitary System"</li>
                            <li><strong>Generate:</strong> Click "Generate" to get your 16-character password</li>
                            <li><strong>Copy Password:</strong> Copy the generated password and paste it above</li>
                        </ol>
                        
                        <div class="alert alert-info mt-3">
                            <strong>Note:</strong> The App Password is different from your regular Gmail password. It's a 16-character code that looks like: <code>abcd efgh ijkl mnop</code>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Current Configuration</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Gmail Address:</strong><br><?php echo MAIL_USERNAME; ?></p>
                        <p><strong>App Password:</strong><br>
                            <span class="badge bg-<?php echo MAIL_PASSWORD !== 'your-app-password' ? 'success' : 'danger'; ?>">
                                <?php echo MAIL_PASSWORD !== 'your-app-password' ? 'Configured' : 'NOT CONFIGURED'; ?>
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong><br><?php echo MAIL_HOST; ?></p>
                        <p><strong>SMTP Port:</strong><br><?php echo MAIL_PORT; ?></p>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-lightbulb"></i> Quick Test</h5>
                    </div>
                    <div class="card-body">
                        <p>After configuring Gmail:</p>
                        <ol class="small">
                            <li>Save your configuration</li>
                            <li>Go to <a href="test_real_email.php">Test Real Email</a></li>
                            <li>Enter your email address</li>
                            <li>Click "Send Test"</li>
                            <li>Check your inbox!</li>
                        </ol>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-shield-check"></i> Security Note</h5>
                    </div>
                    <div class="card-body">
                        <p class="small">App Passwords are secure because:</p>
                        <ul class="small">
                            <li>They're specific to your application</li>
                            <li>They can be revoked anytime</li>
                            <li>They don't give access to your main account</li>
                            <li>They're required for 2FA-enabled accounts</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="test_real_email.php" class="btn btn-success">
                <i class="bi bi-envelope"></i> Test Email Service
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
