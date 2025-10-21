<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';

// Handle verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'verify_water_quality') {
        $water_quality_id = $_POST['water_quality_id'];
        $verification_status = $_POST['verification_status'];
        $admin_remarks = $_POST['admin_remarks'] ?? '';
        
        $update_query = "
            UPDATE water_quality 
            SET verified_by = ?, verified_at = NOW(), admin_remarks = ?
            WHERE id = ?
        ";
        
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("isi", $admin_id, $admin_remarks, $water_quality_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Water quality test verified successfully!";
            
            // Create notification for client
            $client_notif_message = "Your water quality test has been verified by admin. Status: " . $verification_status;
            
            $client_notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES ((SELECT client_id FROM water_quality WHERE id = ?), ?, 'verification', ?, 'in_app')
            ");
            
            $client_notif_stmt->bind_param("iis", $water_quality_id, $water_quality_id, $client_notif_message);
            $client_notif_stmt->execute();
            $client_notif_stmt->close();
            
        } else {
            $_SESSION['error_message'] = "Error verifying test: " . $stmt->error;
        }
        $stmt->close();
        
        header("Location: admin_water_quality_verification.php");
        exit();
    }
}

// Fetch pending water quality tests
$pending_tests_query = "
    SELECT 
        wq.*,
        c.name as client_name,
        c.email as client_email,
        fw.username as field_worker_name,
        fw.name as field_worker_full_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    WHERE wq.verified_by IS NULL
    ORDER BY wq.recorded_at DESC
";

$pending_tests = $conn->query($pending_tests_query)->fetch_all(MYSQLI_ASSOC);

// Fetch verified tests
$verified_tests_query = "
    SELECT 
        wq.*,
        c.name as client_name,
        c.email as client_email,
        fw.username as field_worker_name,
        fw.name as field_worker_full_name,
        u.username as verified_by_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    LEFT JOIN users u ON wq.verified_by = u.id
    WHERE wq.verified_by IS NOT NULL
    ORDER BY wq.verified_at DESC
    LIMIT 20
";

$verified_tests = $conn->query($verified_tests_query)->fetch_all(MYSQLI_ASSOC);

// Statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        SUM(CASE WHEN verified_by IS NULL THEN 1 ELSE 0 END) as pending_verification,
        SUM(CASE WHEN verified_by IS NOT NULL THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_tests,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_tests
    FROM water_quality
    WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";

$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Verification - Admin</title>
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
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h2><i class="fas fa-check-circle me-2"></i>Water Quality Verification</h2>
                        <p class="mb-0">Admin: <?= htmlspecialchars($admin_name) ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['total_tests'] ?></div>
                    <div>Total Tests (30 days)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number text-warning"><?= $stats['pending_verification'] ?></div>
                    <div>Pending Verification</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number text-success"><?= $stats['verified'] ?></div>
                    <div>Verified</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-number text-info"><?= $stats['safe_tests'] ?></div>
                    <div>Safe Tests</div>
                </div>
            </div>
        </div>
        
        <!-- Pending Verification -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="fas fa-clock me-2"></i>Pending Verification (<?= count($pending_tests) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pending_tests)): ?>
                    <p class="text-muted text-center">No pending verifications.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Location</th>
                                    <th>Field Worker</th>
                                    <th>TDS</th>
                                    <th>Turbidity</th>
                                    <th>pH</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_tests as $test): ?>
                                    <tr>
                                        <td><?= date('M d, Y H:i', strtotime($test['recorded_at'])) ?></td>
                                        <td><?= htmlspecialchars($test['client_name']) ?></td>
                                        <td><?= htmlspecialchars($test['location']) ?></td>
                                        <td><?= htmlspecialchars($test['field_worker_name']) ?></td>
                                        <td><?= number_format($test['tds_value'], 2) ?></td>
                                        <td><?= number_format($test['turbidity_value'], 2) ?></td>
                                        <td><?= number_format($test['ph_value'], 2) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower($test['status']) ?>">
                                                <?= $test['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="verifyTest(<?= $test['id'] ?>, '<?= $test['status'] ?>', '<?= htmlspecialchars($test['remarks']) ?>')">
                                                <i class="fas fa-check"></i> Verify
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Verified Tests -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-check-circle me-2"></i>Recently Verified (<?= count($verified_tests) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($verified_tests)): ?>
                    <p class="text-muted text-center">No verified tests yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Location</th>
                                    <th>Field Worker</th>
                                    <th>TDS</th>
                                    <th>Turbidity</th>
                                    <th>pH</th>
                                    <th>Status</th>
                                    <th>Verified By</th>
                                    <th>Verified At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($verified_tests as $test): ?>
                                    <tr>
                                        <td><?= date('M d, Y H:i', strtotime($test['recorded_at'])) ?></td>
                                        <td><?= htmlspecialchars($test['client_name']) ?></td>
                                        <td><?= htmlspecialchars($test['location']) ?></td>
                                        <td><?= htmlspecialchars($test['field_worker_name']) ?></td>
                                        <td><?= number_format($test['tds_value'], 2) ?></td>
                                        <td><?= number_format($test['turbidity_value'], 2) ?></td>
                                        <td><?= number_format($test['ph_value'], 2) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower($test['status']) ?>">
                                                <?= $test['status'] ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($test['verified_by_name']) ?></td>
                                        <td><?= date('M d, Y H:i', strtotime($test['verified_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Verification Modal -->
    <div class="modal fade" id="verificationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Verify Water Quality Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="verify_water_quality">
                        <input type="hidden" name="water_quality_id" id="verify_water_quality_id">
                        <input type="hidden" name="verification_status" id="verify_status">
                        
                        <div class="mb-3">
                            <label class="form-label">Test Status</label>
                            <div id="test_status_display" class="form-control-plaintext"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Field Worker Remarks</label>
                            <div id="field_worker_remarks" class="form-control-plaintext"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="admin_remarks" class="form-label">Admin Remarks</label>
                            <textarea class="form-control" id="admin_remarks" name="admin_remarks" rows="3" placeholder="Add verification notes or comments..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Verify Test</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verifyTest(id, status, remarks) {
            document.getElementById('verify_water_quality_id').value = id;
            document.getElementById('verify_status').value = status;
            document.getElementById('test_status_display').textContent = status;
            document.getElementById('field_worker_remarks').textContent = remarks || 'No remarks provided';
            
            const modal = new bootstrap.Modal(document.getElementById('verificationModal'));
            modal.show();
        }
    </script>
</body>
</html>














