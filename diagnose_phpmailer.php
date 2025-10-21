<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config/gmail_config.php';
require_once 'db.php';

$diagnostics = [];

// Check Gmail configuration
$diagnostics[] = [
    'test' => 'Gmail Configuration',
    'status' => GMAIL_ENABLED ? 'PASS' : 'FAIL',
    'details' => GMAIL_ENABLED ? 'Gmail is enabled' : 'Gmail is disabled'
];

$diagnostics[] = [
    'test' => 'Gmail Username',
    'status' => !empty(GMAIL_USERNAME) ? 'PASS' : 'FAIL',
    'details' => 'Username: ' . GMAIL_USERNAME
];

$diagnostics[] = [
    'test' => 'Gmail App Password',
    'status' => (GMAIL_APP_PASSWORD !== 'your-app-password' && GMAIL_APP_PASSWORD !== 'britaniarj5@gmail.com' && strlen(GMAIL_APP_PASSWORD) === 16) ? 'PASS' : 'FAIL',
    'details' => 'App Password: ' . (strlen(GMAIL_APP_PASSWORD) === 16 ? 'Configured (16 chars)' : 'NOT CONFIGURED (' . strlen(GMAIL_APP_PASSWORD) . ' chars)')
];

$diagnostics[] = [
    'test' => 'SMTP Settings',
    'status' => 'PASS',
    'details' => 'Host: ' . GMAIL_SMTP_HOST . ', Port: ' . GMAIL_SMTP_PORT . ', Secure: ' . GMAIL_SMTP_SECURE
];

// Check if PHPMailer files exist
$diagnostics[] = [
    'test' => 'GmailService.php',
    'status' => file_exists('includes/GmailService.php') ? 'PASS' : 'FAIL',
    'details' => file_exists('includes/GmailService.php') ? 'File exists' : 'File missing'
];

$diagnostics[] = [
    'test' => 'GmailAppointmentHandler.php',
    'status' => file_exists('includes/GmailAppointmentHandler.php') ? 'PASS' : 'FAIL',
    'details' => file_exists('includes/GmailAppointmentHandler.php') ? 'File exists' : 'File missing'
];

// Check database connection
$diagnostics[] = [
    'test' => 'Database Connection',
    'status' => $conn ? 'PASS' : 'FAIL',
    'details' => $conn ? 'Connected to database' : 'Database connection failed'
];

// Check if there are clients with Gmail addresses
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM clients WHERE email LIKE '%@gmail.com'");
$gmailClients = mysqli_fetch_assoc($result)['count'];

$diagnostics[] = [
    'test' => 'Gmail Clients',
    'status' => $gmailClients > 0 ? 'PASS' : 'FAIL',
    'details' => $gmailClients . ' clients with Gmail addresses found'
];

// Check if there are appointments
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments");
$appointmentCount = mysqli_fetch_assoc($result)['count'];

$diagnostics[] = [
    'test' => 'Appointments',
    'status' => $appointmentCount > 0 ? 'PASS' : 'FAIL',
    'details' => $appointmentCount . ' appointments found'
];

// Test PHPMailer if possible
if (GMAIL_APP_PASSWORD !== 'your-app-password' && GMAIL_APP_PASSWORD !== 'britaniarj5@gmail.com' && strlen(GMAIL_APP_PASSWORD) === 16) {
    try {
        require_once 'includes/GmailService.php';
        $gmailService = new GmailService($conn);
        
        // Don't actually send, just test the setup
        $diagnostics[] = [
            'test' => 'PHPMailer Setup',
            'status' => 'PASS',
            'details' => 'GmailService class loaded successfully'
        ];
    } catch (Exception $e) {
        $diagnostics[] = [
            'test' => 'PHPMailer Setup',
            'status' => 'FAIL',
            'details' => 'Error: ' . $e->getMessage()
        ];
    }
} else {
    $diagnostics[] = [
        'test' => 'PHPMailer Setup',
        'status' => 'FAIL',
        'details' => 'Cannot test - Gmail App Password not configured'
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHPMailer Diagnostics | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-bug text-warning"></i> PHPMailer Diagnostics</h1>
        <p class="text-muted">Diagnose why PHPMailer is not working</p>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-list-check"></i> System Diagnostics</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($diagnostics as $diagnostic): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                                <div>
                                    <h6 class="mb-1"><?php echo $diagnostic['test']; ?></h6>
                                    <small class="text-muted"><?php echo $diagnostic['details']; ?></small>
                                </div>
                                <span class="badge bg-<?php echo $diagnostic['status'] === 'PASS' ? 'success' : 'danger'; ?>">
                                    <?php echo $diagnostic['status']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Current Configuration</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Gmail Enabled:</strong> <?php echo GMAIL_ENABLED ? 'Yes' : 'No'; ?></p>
                        <p><strong>Gmail Username:</strong> <?php echo GMAIL_USERNAME; ?></p>
                        <p><strong>App Password:</strong> 
                            <span class="badge bg-<?php echo (GMAIL_APP_PASSWORD !== 'your-app-password' && GMAIL_APP_PASSWORD !== 'britaniarj5@gmail.com' && strlen(GMAIL_APP_PASSWORD) === 16) ? 'success' : 'danger'; ?>">
                                <?php echo (GMAIL_APP_PASSWORD !== 'your-app-password' && GMAIL_APP_PASSWORD !== 'britaniarj5@gmail.com' && strlen(GMAIL_APP_PASSWORD) === 16) ? 'Configured' : 'NOT CONFIGURED'; ?>
                            </span>
                        </p>
                        <p><strong>SMTP Host:</strong> <?php echo GMAIL_SMTP_HOST; ?></p>
                        <p><strong>SMTP Port:</strong> <?php echo GMAIL_SMTP_PORT; ?></p>
                        
                        <?php if (GMAIL_APP_PASSWORD === 'your-app-password' || GMAIL_APP_PASSWORD === 'britaniarj5@gmail.com' || strlen(GMAIL_APP_PASSWORD) !== 16): ?>
                            <div class="alert alert-danger">
                                <strong>MAIN ISSUE:</strong> Gmail App Password is not configured properly!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-tools"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="fix_phpmailer_now.php" class="btn btn-danger btn-sm mb-2">
                            <i class="bi bi-wrench"></i> Fix PHPMailer Now
                        </a><br>
                        <a href="test_gmail_simple.php" class="btn btn-info btn-sm mb-2">
                            <i class="bi bi-envelope"></i> Test Gmail
                        </a><br>
                        <a href="client.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-arrow-left"></i> Back to Admin
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
