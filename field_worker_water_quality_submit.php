<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has field worker role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_worker') {
    header("Location: field_worker_dashboard.php");
    exit();
}

$field_worker_id = $_SESSION['user_id'];
$field_worker_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Field Worker';

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_water_quality'])) {
    $client_id = $_POST['client_id'] ?? null;
    $location = $_POST['location'] ?? '';
    $tds_value = $_POST['tds_value'] ?? 0;
    $turbidity_value = $_POST['turbidity_value'] ?? 0;
    $temperature = $_POST['temperature'] ?? null;
    $remarks = $_POST['remarks'] ?? '';
    
    // Validate required fields
    if (empty($client_id) || empty($location) || empty($tds_value) || empty($turbidity_value)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Determine water safety status
        $status = 'Safe';
        if ($tds_value > 500 || $turbidity_value > 5) {
            $status = 'Unsafe';
        }
        
        $insert_query = "
            INSERT INTO water_quality 
            (client_id, field_worker_id, location, tds_value, turbidity_value, 
             temperature, status, remarks, recorded_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ";
        
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("iisddss", 
            $client_id, $field_worker_id, $location, $tds_value, $turbidity_value, 
            $temperature, $status, $remarks
        );
        
        if ($stmt->execute()) {
            $success_message = "Water quality data submitted successfully!";
            
            // Create notification for admin
            $notification_message = "New water quality test submitted by field worker for client ID: " . $client_id . " at location: " . $location . ". Status: " . $status;
            
            // Try to create notification with error handling
            try {
                $notif_stmt = $conn->prepare("
                    INSERT INTO notifications 
                    (user_id, type, title, message, created_at) 
                    VALUES (1, 'water_quality_test', 'New Water Quality Test', ?, NOW())
                ");
                
                $notif_stmt->bind_param("s", $notification_message);
                $notif_stmt->execute();
                $notif_stmt->close();
            } catch (Exception $e) {
                // Log error but don't stop the process
                error_log("Notification creation failed: " . $e->getMessage());
            }
            
            // Create notification for client
            $client_notif_message = "New water quality test results available for location: " . $location . ". Status: " . $status . " (Pending verification)";
            
            $client_notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES (?, LAST_INSERT_ID(), 'new_result', ?, 'in_app')
            ");
            
            $client_notif_stmt->bind_param("is", $client_id, $client_notif_message);
            $client_notif_stmt->execute();
            $client_notif_stmt->close();
            
        } else {
            $error_message = "Error submitting data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch clients
$clients = $conn->query("SELECT client_id, name, email FROM clients WHERE status = 'active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Fetch worker's recent submissions
$submissions_query = "
    SELECT wq.*, c.name as client_name, u.username as verified_by_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users u ON wq.verified_by = u.id
    WHERE wq.field_worker_id = ?
    ORDER BY wq.recorded_at DESC
    LIMIT 10
";
$stmt = $conn->prepare($submissions_query);
$stmt->bind_param("i", $field_worker_id);
$stmt->execute();
$submissions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Water Quality Data - Field Worker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-safe {
            background-color: #d4edda;
            color: #155724;
        }
        .status-unsafe {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h2><i class="fas fa-tint me-2"></i>Submit Water Quality Data</h2>
                        <p class="mb-0">Field Worker: <?= htmlspecialchars($field_worker_name) ?></p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error_message) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="client_id" class="form-label"><i class="fas fa-user me-2"></i>Client *</label>
                                    <select class="form-control" id="client_id" name="client_id" required>
                                        <option value="">Select a client</option>
                                        <?php foreach ($clients as $client): ?>
                                            <option value="<?= $client['client_id'] ?>"><?= htmlspecialchars($client['name']) ?> (<?= htmlspecialchars($client['email']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="location" class="form-label"><i class="fas fa-map-marker-alt me-2"></i>Location *</label>
                                    <input type="text" class="form-control" id="location" name="location" required placeholder="e.g., Barangay Poblacion">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="tds_value" class="form-label"><i class="fas fa-tint me-2"></i>TDS (ppm) *</label>
                                    <input type="number" class="form-control" id="tds_value" name="tds_value" step="0.01" min="0" max="2000" required placeholder="0.00">
                                    <div class="form-text">Total Dissolved Solids</div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="turbidity_value" class="form-label"><i class="fas fa-eye me-2"></i>Turbidity (NTU) *</label>
                                    <input type="number" class="form-control" id="turbidity_value" name="turbidity_value" step="0.01" min="0" max="100" required placeholder="0.00">
                                    <div class="form-text">Water Clarity</div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="temperature" class="form-label"><i class="fas fa-thermometer-half me-2"></i>Temperature (°C)</label>
                                    <input type="number" class="form-control" id="temperature" name="temperature" step="0.1" min="-10" max="50" placeholder="25.0">
                                    <div class="form-text">Optional</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="remarks" class="form-label"><i class="fas fa-comment me-2"></i>Remarks</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Additional notes or observations..."></textarea>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" name="submit_water_quality" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Water Quality Data
                                </button>
                                <a href="field_worker_dashboard.php" class="btn btn-outline-secondary btn-lg ms-3">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Recent Submissions -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Recent Submissions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($submissions)): ?>
                            <p class="text-muted text-center">No submissions yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Client</th>
                                            <th>Location</th>
                                            <th>TDS</th>
                                            <th>Turbidity</th>
                                            <th>Status</th>
                                            <th>Verified</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($submissions as $submission): ?>
                                            <tr>
                                                <td><?= date('M d, Y H:i', strtotime($submission['recorded_at'])) ?></td>
                                                <td><?= htmlspecialchars($submission['client_name']) ?></td>
                                                <td><?= htmlspecialchars($submission['location']) ?></td>
                                                <td><?= number_format($submission['tds_value'], 2) ?></td>
                                                <td><?= number_format($submission['turbidity_value'], 2) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= strtolower($submission['status']) ?>">
                                                        <?= $submission['status'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($submission['verified_by']): ?>
                                                        <span class="status-badge status-safe">Verified</span>
                                                    <?php else: ?>
                                                        <span class="status-badge status-pending">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


