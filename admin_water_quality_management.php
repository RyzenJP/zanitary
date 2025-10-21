<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

include 'db.php';

$admin_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];

// Fetch water quality statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_tests,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_tests,
        SUM(CASE WHEN verified_by IS NOT NULL THEN 1 ELSE 0 END) as verified_tests,
        SUM(CASE WHEN verified_by IS NULL THEN 1 ELSE 0 END) as pending_verification
    FROM water_quality
    WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Fetch recent water quality submissions
$recent_submissions_query = "
    SELECT 
        wq.id,
        wq.client_id,
        c.client_name,
        wq.field_worker_id,
        u.name as field_worker_name,
        wq.location,
        wq.tds_value,
        wq.turbidity_value,
        wq.ph_value,
        wq.temperature,
        wq.status,
        wq.remarks,
        wq.admin_remarks,
        wq.verified_by,
        admin.name as verified_by_name,
        wq.verified_at,
        wq.recorded_at
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users u ON wq.field_worker_id = u.id
    LEFT JOIN users admin ON wq.verified_by = admin.id
    ORDER BY wq.recorded_at DESC
    LIMIT 50
";
$submissions_result = $conn->query($recent_submissions_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Management | Admin Dashboard</title>

    <!-- AdminLTE Version: 3.2.0 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-dark: #2563eb;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .stat-card {
            border-radius: 12px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card .small-box {
            border-radius: 12px;
            padding: 20px;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-safe {
            background-color: #d4edda;
            color: #155724;
        }

        .status-unsafe {
            background-color: #f8d7da;
            color: #721c24;
        }

        .verify-badge {
            background-color: #fff3cd;
            color: #856404;
        }

        .verified-badge {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .action-buttons .btn {
            margin-right: 5px;
            padding: 0.375rem 0.75rem;
        }

        .water-param {
            display: inline-block;
            margin-right: 15px;
            padding: 5px 10px;
            background: #f8f9fa;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .water-param strong {
            color: var(--primary-color);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .page-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">
        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                </li>
            </ul>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="refreshData()">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <span class="nav-link"><?php echo htmlspecialchars($full_name); ?></span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Sidebar -->
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <a href="dashboard.php" class="brand-link">
                <span class="brand-text font-weight-light">Water Quality Admin</span>
            </a>

            <div class="sidebar">
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_water_quality_management.php" class="nav-link active">
                                <i class="nav-icon fas fa-tint"></i>
                                <p>Water Quality</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="map.php" class="nav-link">
                                <i class="nav-icon fas fa-map"></i>
                                <p>Map View</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="client.php" class="nav-link">
                                <i class="nav-icon fas fa-users"></i>
                                <p>Clients</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="sensor/predictive_dashboard.php" class="nav-link">
                                <i class="nav-icon fas fa-chart-line"></i>
                                <p>Predictive Analytics</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="page-header">
                        <h1><i class="fas fa-tint mr-2"></i>Water Quality Management</h1>
                        <p class="mb-0">Monitor and verify water quality tests from field workers</p>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">
                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-lg-3 col-6">
                            <div class="stat-card">
                                <div class="small-box bg-info">
                                    <div class="inner">
                                        <h3><?php echo $stats['total_tests'] ?? 0; ?></h3>
                                        <p>Total Tests (30 Days)</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-flask"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-6">
                            <div class="stat-card">
                                <div class="small-box bg-success">
                                    <div class="inner">
                                        <h3><?php echo $stats['safe_tests'] ?? 0; ?></h3>
                                        <p>Safe Water</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-6">
                            <div class="stat-card">
                                <div class="small-box bg-danger">
                                    <div class="inner">
                                        <h3><?php echo $stats['unsafe_tests'] ?? 0; ?></h3>
                                        <p>Unsafe Water</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-6">
                            <div class="stat-card">
                                <div class="small-box bg-warning">
                                    <div class="inner">
                                        <h3><?php echo $stats['pending_verification'] ?? 0; ?></h3>
                                        <p>Pending Verification</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Water Quality Submissions Table -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-list mr-2"></i>Water Quality Submissions</h3>
                            <div class="card-tools">
                                <button class="btn btn-sm btn-primary" onclick="refreshData()">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </button>
                                <button class="btn btn-sm btn-success" onclick="exportData()">
                                    <i class="fas fa-download"></i> Export
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <table id="waterQualityTable" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Location</th>
                                        <th>Field Worker</th>
                                        <th>Parameters</th>
                                        <th>Status</th>
                                        <th>Verification</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $submissions_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($row['recorded_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['client_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                                        <td><?php echo htmlspecialchars($row['field_worker_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <div class="water-param">
                                                <strong>TDS:</strong> <?php echo round($row['tds_value'], 1); ?> ppm
                                            </div>
                                            <div class="water-param">
                                                <strong>Turb:</strong> <?php echo round($row['turbidity_value'], 2); ?> NTU
                                            </div>
                                            <div class="water-param">
                                                <strong>pH:</strong> <?php echo round($row['ph_value'], 1); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['verified_by']): ?>
                                                <span class="status-badge verified-badge">
                                                    <i class="fas fa-check"></i> Verified
                                                </span>
                                                <br>
                                                <small><?php echo htmlspecialchars($row['verified_by_name']); ?></small>
                                            <?php else: ?>
                                                <span class="status-badge verify-badge">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (!$row['verified_by']): ?>
                                            <button class="btn btn-sm btn-success" onclick="verifyTest(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateStatus(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <strong>Water Quality Management System</strong> - Admin Dashboard
            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> 1.0.0
            </div>
        </footer>
    </div>

    <!-- View Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-2"></i>Water Quality Test Details</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="detailsModalBody">
                    <!-- Content loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Verify Test Modal -->
    <div class="modal fade" id="verifyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle mr-2"></i>Verify Water Test</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="verifyForm">
                        <input type="hidden" id="verifyTestId" name="test_id">
                        <div class="form-group">
                            <label for="adminRemarks">Admin Remarks</label>
                            <textarea class="form-control" id="adminRemarks" name="admin_remarks" rows="3" placeholder="Add your verification remarks..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="submitVerification()">
                        <i class="fas fa-check"></i> Verify
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Update Water Status</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="updateStatusForm">
                        <input type="hidden" id="updateTestId" name="test_id">
                        <div class="form-group">
                            <label for="waterStatus">Water Status</label>
                            <select class="form-control" id="waterStatus" name="status">
                                <option value="Safe">Safe</option>
                                <option value="Unsafe">Unsafe</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="statusRemarks">Remarks</label>
                            <textarea class="form-control" id="statusRemarks" name="admin_remarks" rows="3" placeholder="Reason for status change..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitStatusUpdate()">
                        <i class="fas fa-save"></i> Update
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE -->
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#waterQualityTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25,
                responsive: true
            });
        });

        // View test details
        function viewDetails(testId) {
            fetch(`api/sensor_integration.php?action=get_water_quality_history&limit=1`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_water_quality_history',
                    test_id: testId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    const test = data.data[0];
                    const html = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Test Information</h6>
                                <p><strong>Test ID:</strong> ${test.id}</p>
                                <p><strong>Date:</strong> ${new Date(test.recorded_at).toLocaleString()}</p>
                                <p><strong>Client:</strong> ${test.client_name || 'N/A'}</p>
                                <p><strong>Location:</strong> ${test.location}</p>
                                <p><strong>Field Worker:</strong> ${test.field_worker_name || 'N/A'}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Water Parameters</h6>
                                <p><strong>TDS:</strong> ${test.tds_value} ppm</p>
                                <p><strong>Turbidity:</strong> ${test.turbidity_value} NTU</p>
                                <p><strong>pH Level:</strong> ${test.ph_value}</p>
                                <p><strong>Temperature:</strong> ${test.temperature || 'N/A'}°C</p>
                                <p><strong>Status:</strong> <span class="badge badge-${test.status === 'Safe' ? 'success' : 'danger'}">${test.status}</span></p>
                            </div>
                        </div>
                        <hr>
                        ${test.remarks ? `<div><h6>Field Worker Remarks</h6><p>${test.remarks}</p></div>` : ''}
                        ${test.admin_remarks ? `<div><h6>Admin Remarks</h6><p>${test.admin_remarks}</p></div>` : ''}
                        ${test.verified_by ? `<div class="alert alert-info"><strong>Verified by:</strong> ${test.verified_by_name} on ${new Date(test.verified_at).toLocaleString()}</div>` : ''}
                    `;
                    document.getElementById('detailsModalBody').innerHTML = html;
                    $('#detailsModal').modal('show');
                } else {
                    Swal.fire('Error', 'Failed to load test details', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load test details', 'error');
            });
        }

        // Verify test
        function verifyTest(testId) {
            document.getElementById('verifyTestId').value = testId;
            $('#verifyModal').modal('show');
        }

        // Submit verification
        function submitVerification() {
            const testId = document.getElementById('verifyTestId').value;
            const remarks = document.getElementById('adminRemarks').value;

            fetch('api/admin_water_quality.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'verify_test',
                    test_id: testId,
                    admin_remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Test Verified!',
                        text: 'Water quality test has been verified successfully',
                        timer: 2000
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.error || 'Failed to verify test', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to verify test', 'error');
            });
        }

        // Update status
        function updateStatus(testId, currentStatus) {
            document.getElementById('updateTestId').value = testId;
            document.getElementById('waterStatus').value = currentStatus;
            $('#updateStatusModal').modal('show');
        }

        // Submit status update
        function submitStatusUpdate() {
            const testId = document.getElementById('updateTestId').value;
            const status = document.getElementById('waterStatus').value;
            const remarks = document.getElementById('statusRemarks').value;

            fetch('api/admin_water_quality.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_status',
                    test_id: testId,
                    status: status,
                    admin_remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Status Updated!',
                        text: 'Water status has been updated successfully',
                        timer: 2000
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.error || 'Failed to update status', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update status', 'error');
            });
        }

        // Refresh data
        function refreshData() {
            location.reload();
        }

        // Export data
        function exportData() {
            window.location.href = 'api/admin_water_quality.php?action=export_data';
        }
    </script>
</body>
</html>
