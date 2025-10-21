<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';

// Get a sample appointment with admin response
$result = mysqli_query($conn, "
    SELECT a.*, c.email, c.phone 
    FROM appointments a 
    JOIN clients c ON a.client_id = c.client_id 
    WHERE a.reason_details IS NOT NULL 
    AND a.reason_details != '' 
    LIMIT 1
");

$appointment = null;
if ($result && $result->num_rows > 0) {
    $appointment = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Appointment Details | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-calendar-check text-primary"></i> Test Appointment Details & Admin Response</h1>
        <p class="text-muted">Verify that the "Appointment Details & Admin Response" section is working properly</p>

        <?php if ($appointment): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> Found an appointment with admin response for testing!
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle"></i> Sample Appointment Data</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Appointment ID:</strong> #<?php echo $appointment['appointment_id']; ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-<?php 
                                    echo $appointment['status'] === 'approved' ? 'success' : 
                                        ($appointment['status'] === 'rejected' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php echo ucfirst(str_replace('-', ' ', $appointment['status'])); ?>
                                </span>
                            </p>
                            <p><strong>Date:</strong> <?php echo $appointment['appointment_date']; ?></p>
                            <p><strong>Time:</strong> <?php echo $appointment['appointment_time']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Client Email:</strong> <?php echo $appointment['email']; ?></p>
                            <p><strong>Client Phone:</strong> <?php echo $appointment['phone']; ?></p>
                            <p><strong>Barangay:</strong> <?php echo $appointment['barangay']; ?></p>
                            <p><strong>Reason:</strong> <?php echo $appointment['reason']; ?></p>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <strong>Admin Response:</strong>
                        <div class="alert alert-<?php 
                            echo $appointment['status'] === 'approved' ? 'success' : 
                                ($appointment['status'] === 'rejected' ? 'danger' : 'warning'); 
                        ?> p-3">
                            <i class="bi bi-<?php 
                                echo $appointment['status'] === 'approved' ? 'check-circle' : 
                                    ($appointment['status'] === 'rejected' ? 'x-circle' : 'calendar-week'); 
                            ?> me-2"></i>
                            <strong><?php echo ucfirst(str_replace('-', ' ', $appointment['status'])); ?></strong><br>
                            <?php echo $appointment['reason_details']; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h5><i class="bi bi-eye"></i> How It Appears in Client View</h5>
                </div>
                <div class="card-body">
                    <p>The "Appointment Details & Admin Response" section appears when clients click the "View Details" button. It shows:</p>
                    <ul>
                        <li><strong>Appointment Details:</strong> ID, Status, Date, Time, Barangay, Purpose</li>
                        <li><strong>Admin Response:</strong> Status with color-coded styling and admin's feedback</li>
                        <li><strong>Visual Indicators:</strong> Icons and badges based on appointment status</li>
                    </ul>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Note:</strong> The "View Details" button shows a megaphone badge when admin response is available.
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> No appointments with admin responses found for testing.
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="client.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Back to Admin Panel
            </a>
            <a href="client_appointments.php" class="btn btn-info">
                <i class="bi bi-calendar-check"></i> View Client Appointments
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
