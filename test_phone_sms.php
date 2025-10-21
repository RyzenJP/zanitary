<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'includes/SMSService.php';
require_once 'includes/AppointmentSMSHandler.php';
require_once 'db.php';

$message = '';
$phoneTestResult = null;

if ($_POST && isset($_POST['test_appointment_id'])) {
    $appointmentId = $_POST['test_appointment_id'];
    
    try {
        $smsHandler = new AppointmentSMSHandler($conn);
        $phoneTestResult = $smsHandler->testPhoneRetrieval($appointmentId);
        
        if ($phoneTestResult['success']) {
            $message = 'Phone retrieval test successful!';
        } else {
            $message = 'Phone retrieval test failed: ' . $phoneTestResult['message'];
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phone & SMS Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>Phone & SMS Test</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5>Test Phone Number Retrieval</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="test_appointment_id" class="form-label">Appointment ID:</label>
                        <input type="number" class="form-control" id="test_appointment_id" name="test_appointment_id" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Test Phone Retrieval</button>
                </form>
                
                <?php if ($phoneTestResult && $phoneTestResult['success']): ?>
                    <div class="mt-3 p-3 bg-light border rounded">
                        <h6>Test Results:</h6>
                        <ul>
                            <li><strong>Appointment ID:</strong> <?php echo $phoneTestResult['appointment_id']; ?></li>
                            <li><strong>Client ID:</strong> <?php echo $phoneTestResult['client_id']; ?></li>
                            <li><strong>Client Name:</strong> <?php echo $phoneTestResult['client_name']; ?></li>
                            <li><strong>Phone Found:</strong> <?php echo $phoneTestResult['phone_found'] ? 'Yes' : 'No'; ?></li>
                            <li><strong>Phone Number:</strong> <?php echo $phoneTestResult['phone_number'] ?: 'Not found'; ?></li>
                            <li><strong>Appointment Date:</strong> <?php echo $phoneTestResult['appointment_date']; ?></li>
                            <li><strong>Appointment Time:</strong> <?php echo $phoneTestResult['appointment_time']; ?></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="test_sms_service.php" class="btn btn-success">Go to SMS Test Page</a>
        </div>
    </div>
</body>
</html>
