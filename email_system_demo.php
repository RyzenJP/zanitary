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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $phpmailerService = new PHPMailerService($conn);
        
        switch ($action) {
            case 'test_individual':
                $result = $phpmailerService->sendEmail(
                    'client888@gmail.com',
                    'Test Individual Email',
                    '<h2>Test Individual Email</h2><p>This is a test email sent to an individual client.</p>'
                );
                $message = $result['success'] ? 'Individual email sent successfully!' : 'Failed: ' . $result['message'];
                break;
                
            case 'test_bulk':
                $emails = ['client888@gmail.com', 'client355@gmail.com'];
                $successCount = 0;
                foreach ($emails as $email) {
                    $result = $phpmailerService->sendEmail($email, 'Test Bulk Email', '<h2>Test Bulk Email</h2><p>This is a test bulk email.</p>');
                    if ($result['success']) $successCount++;
                }
                $message = "Bulk email sent to $successCount recipients!";
                break;
                
            case 'test_appointment':
                // Get first appointment for testing
                $result = mysqli_query($conn, "SELECT appointment_id FROM appointments LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $appointment = mysqli_fetch_assoc($result);
                    $emailResult = $phpmailerService->sendAppointmentApproval($appointment['appointment_id']);
                    $message = $emailResult['success'] ? 'Appointment email sent successfully!' : 'Failed: ' . $emailResult['message'];
                } else {
                    $message = 'No appointments found for testing';
                }
                break;
        }
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get email statistics
$totalEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs")->fetch_assoc()['count'];
$successfulEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'sent'")->fetch_assoc()['count'];
$failedEmails = $conn->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'failed'")->fetch_assoc()['count'];
$recentEmails = $conn->query("SELECT * FROM email_logs ORDER BY sent_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email System Demo | Admin Dashboard</title>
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
        .flow-arrow {
            text-align: center;
            font-size: 24px;
            color: #007bff;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-envelope-fill text-primary"></i> Email System Demo</h1>
        <p class="text-muted">See how the email system works step by step</p>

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
                <div class="card step-card">
                    <div class="card-header">
                        <h5><i class="bi bi-diagram-3"></i> How Email System Works</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">1</span>
                            <div>
                                <h6>Admin Initiates Email</h6>
                                <p class="mb-0">Admin clicks email button in client management or bulk email button</p>
                            </div>
                        </div>
                        
                        <div class="flow-arrow">↓</div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">2</span>
                            <div>
                                <h6>Email Form Opens</h6>
                                <p class="mb-0">Modal opens with email form (subject, message, template options)</p>
                            </div>
                        </div>
                        
                        <div class="flow-arrow">↓</div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">3</span>
                            <div>
                                <h6>Form Processing</h6>
                                <p class="mb-0">PHP processes form data, applies templates, validates input</p>
                            </div>
                        </div>
                        
                        <div class="flow-arrow">↓</div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">4</span>
                            <div>
                                <h6>PHPMailer Service</h6>
                                <p class="mb-0">PHPMailerService connects to Gmail SMTP server</p>
                            </div>
                        </div>
                        
                        <div class="flow-arrow">↓</div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <span class="step-number">5</span>
                            <div>
                                <h6>Email Sent</h6>
                                <p class="mb-0">Gmail SMTP sends email to client's inbox</p>
                            </div>
                        </div>
                        
                        <div class="flow-arrow">↓</div>
                        
                        <div class="d-flex align-items-start">
                            <span class="step-number">6</span>
                            <div>
                                <h6>Database Logging</h6>
                                <p class="mb-0">Email attempt is logged in email_logs table</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-play-circle"></i> Test Email System</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_individual">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-envelope"></i> Test Individual Email
                                    </button>
                                </form>
                                <small class="text-muted">Send test email to client888@gmail.com</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_bulk">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="bi bi-envelope-plus"></i> Test Bulk Email
                                    </button>
                                </form>
                                <small class="text-muted">Send test emails to multiple clients</small>
                            </div>
                            
                            <div class="col-md-4">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="test_appointment">
                                    <button type="submit" class="btn btn-info w-100">
                                        <i class="bi bi-calendar-check"></i> Test Appointment Email
                                    </button>
                                </form>
                                <small class="text-muted">Send appointment approval email</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-bar-chart"></i> Email Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <h4 class="text-primary"><?php echo $totalEmails; ?></h4>
                                <small>Total Emails</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-success"><?php echo $successfulEmails; ?></h4>
                                <small>Successful</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-danger"><?php echo $failedEmails; ?></h4>
                                <small>Failed</small>
                            </div>
                        </div>
                        
                        <?php if ($successfulEmails > 0): ?>
                            <div class="progress mt-3">
                                <div class="progress-bar bg-success" style="width: <?php echo ($successfulEmails / $totalEmails) * 100; ?>%"></div>
                            </div>
                            <small class="text-muted">Success Rate: <?php echo round(($successfulEmails / $totalEmails) * 100, 1); ?>%</small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history"></i> Recent Emails</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentEmails)): ?>
                            <?php foreach ($recentEmails as $email): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <small class="fw-bold"><?php echo htmlspecialchars($email['recipient_email']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($email['subject']); ?></small>
                                    </div>
                                    <span class="badge bg-<?php echo $email['status'] === 'sent' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($email['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted mb-0">No emails sent yet</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Email Types</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><i class="bi bi-envelope text-primary"></i> Individual Client Emails</li>
                            <li><i class="bi bi-envelope-plus text-success"></i> Bulk Emails</li>
                            <li><i class="bi bi-calendar-check text-info"></i> Appointment Notifications</li>
                            <li><i class="bi bi-megaphone text-warning"></i> Service Updates</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-gear"></i> Technical Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>SMTP Configuration</h6>
                            <ul class="list-unstyled">
                                <li><strong>Host:</strong> smtp.gmail.com</li>
                                <li><strong>Port:</strong> 587</li>
                                <li><strong>Encryption:</strong> TLS</li>
                                <li><strong>Authentication:</strong> Gmail App Password</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Features</h6>
                            <ul class="list-unstyled">
                                <li><strong>Templates:</strong> 8 pre-built templates</li>
                                <li><strong>Bulk Sending:</strong> Multiple recipients</li>
                                <li><strong>Logging:</strong> Database tracking</li>
                                <li><strong>Error Handling:</strong> Comprehensive</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Client Management
            </a>
            <a href="test_phpmailer_integration.php" class="btn btn-info">
                <i class="bi bi-envelope"></i> Test PHPMailer
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
