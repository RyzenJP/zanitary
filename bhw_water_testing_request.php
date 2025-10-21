<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? '';

// Sample water testing request data
$waterTestingRequests = [
    [
        'id' => 'WT001',
        'location' => 'Barangay Hall',
        'testing_type' => 'Bacterial Analysis',
        'urgency' => 'High',
        'status' => 'Pending',
        'date_submitted' => '2024-01-15'
    ],
    [
        'id' => 'WT002',
        'location' => 'Public Market',
        'testing_type' => 'Comprehensive Analysis',
        'urgency' => 'Medium',
        'status' => 'Approved',
        'date_submitted' => '2024-01-10'
    ],
    [
        'id' => 'WT003',
        'location' => 'Elementary School',
        'testing_type' => 'Chemical Analysis',
        'urgency' => 'Low',
        'status' => 'Completed',
        'date_submitted' => '2024-01-05'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Water Testing - BHW Dashboard</title>
    <?= getCacheControlMetaTags() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-dark: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --border-radius-lg: 16px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--light-bg);
            color: var(--text-primary);
            padding-top: 76px;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: sticky;
            top: 76px;
            overflow-y: auto;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--card-bg) 0%, var(--light-bg) 100%);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .page-title {
            color: var(--text-primary);
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.5rem;
            border-bottom: none;
        }

        .card-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 1.25rem;
        }

        .card-body {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .table {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table thead th {
            background: var(--light-bg);
            border: none;
            font-weight: 600;
            color: var(--text-primary);
            padding: 1rem;
        }

        .table tbody td {
            padding: 1rem;
            border-top: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.5rem 0.75rem;
            border-radius: 1rem;
            font-weight: 600;
        }

        .badge-pending { background-color: var(--warning-color); color: white; }
        .badge-approved { background-color: var(--success-color); color: white; }
        .badge-completed { background-color: var(--primary-color); color: white; }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0;
            border-left: 3px solid transparent;
        }

        .nav-link:hover {
            background-color: var(--light-bg);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }

        .nav-link.active {
            background-color: var(--primary-color);
            color: white;
            border-left-color: var(--primary-color);
        }

        .nav-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; height: auto; }
            .main-content { padding: 1rem; }
            .page-header { padding: 1.5rem; }
            .page-title { font-size: 1.75rem; }
            .card-body { padding: 1.5rem; }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white" href="bhw_dashboard.php">
                <i class="bi bi-droplet-fill me-2"></i>
                Water Sanitation System
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar d-inline-block me-2">
                            <?php echo strtoupper(substr($bhw_username, 0, 1)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($bhw_name); ?></span>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="bhw_dashboard.php"><i class="bi bi-house me-2"></i>Dashboard</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#" onclick="confirmLogout()"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="p-3 border-bottom">
                <h5 class="mb-1"><i class="bi bi-person-circle me-2"></i>BHW Portal</h5>
                <small class="text-muted">Barangay Health Worker</small>
            </div>
            <nav class="nav flex-column">
                <a class="nav-link" href="bhw_dashboard.php">
                    <i class="bi bi-house"></i>Dashboard
                </a>
                <a class="nav-link" href="bhw_water_status.php">
                    <i class="bi bi-droplet"></i>Water Quality Status
                </a>
                <a class="nav-link" href="bhw_sanitation_schedules.php">
                    <i class="bi bi-calendar-check"></i>Sanitation Schedules
                </a>
                <a class="nav-link" href="bhw_water_concerns.php">
                    <i class="bi bi-exclamation-triangle"></i>Report Concerns
                </a>
                <a class="nav-link" href="bhw_manage_forms.php">
                    <i class="bi bi-file-earmark-text"></i>Manage Assigned Forms
                </a>
                <div class="dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-clipboard-data"></i>Submit Water Quality Info
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="bhw_submit_reports.php">
                            <i class="bi bi-file-earmark-arrow-up me-2"></i>Submit Reports to Admin
                        </a></li>
                        <li><a class="dropdown-item" href="bhw_household_feedback.php">
                            <i class="bi bi-chat-square-text me-2"></i>Input Household Feedback
                        </a></li>
                        <li><a class="dropdown-item" href="bhw_basic_observations.php">
                            <i class="bi bi-eye me-2"></i>Add Basic Observations
                        </a></li>
                    </ul>
                </div>
                <a class="nav-link" href="bhw_notifications.php">
                    <i class="bi bi-bell"></i>Notifications
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">Request Water Testing</h1>
                <p class="page-subtitle">Submit water testing requests and track their status</p>
            </div>

            <!-- Request Form Card -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="bi bi-clipboard-plus me-2"></i>New Water Testing Request</h2>
                </div>
                <div class="card-body">
                    <form id="waterTestingForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="location" class="form-label">Testing Location *</label>
                                    <input type="text" class="form-control" id="location" name="location" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="waterSource" class="form-label">Water Source Type *</label>
                                    <select class="form-select" id="waterSource" name="waterSource" required>
                                        <option value="">Select water source type</option>
                                        <option value="tap">Tap Water</option>
                                        <option value="well">Well Water</option>
                                        <option value="spring">Spring Water</option>
                                        <option value="river">River Water</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="testingType" class="form-label">Testing Type *</label>
                                    <select class="form-select" id="testingType" name="testingType" required>
                                        <option value="">Select testing type</option>
                                        <option value="bacterial">Bacterial Analysis</option>
                                        <option value="chemical">Chemical Analysis</option>
                                        <option value="physical">Physical Analysis</option>
                                        <option value="comprehensive">Comprehensive Analysis</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="urgency" class="form-label">Urgency Level *</label>
                                    <select class="form-select" id="urgency" name="urgency" required>
                                        <option value="">Select urgency level</option>
                                        <option value="low">Low Priority</option>
                                        <option value="medium">Medium Priority</option>
                                        <option value="high">High Priority</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="reason" class="form-label">Reason for Testing *</label>
                            <textarea class="form-control" id="reason" name="reason" rows="4" required 
                                      placeholder="Please describe the reason for requesting water testing..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="additionalInfo" class="form-label">Additional Information</label>
                            <textarea class="form-control" id="additionalInfo" name="additionalInfo" rows="3" 
                                      placeholder="Any additional information that might be helpful..."></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i>Submit Request
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise me-2"></i>Reset Form
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Request History Card -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="bi bi-clock-history me-2"></i>Request History</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Location</th>
                                    <th>Testing Type</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                    <th>Date Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($waterTestingRequests as $request): ?>
                                <tr>
                                    <td>#<?php echo $request['id']; ?></td>
                                    <td><?php echo $request['location']; ?></td>
                                    <td><?php echo $request['testing_type']; ?></td>
                                    <td><span class="badge badge-pending"><?php echo $request['urgency']; ?></span></td>
                                    <td><span class="badge badge-<?php echo strtolower($request['status']); ?>"><?php echo $request['status']; ?></span></td>
                                    <td><?php echo $request['date_submitted']; ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewRequest('<?php echo $request['id']; ?>')">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Form Submission
        document.getElementById('waterTestingForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Submitting...';
            submitBtn.disabled = true;

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Request Submitted!',
                    text: 'Your water testing request has been submitted successfully.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    this.reset();
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            }, 2000);
        });

        // View Request Details
        function viewRequest(requestId) {
            Swal.fire({
                title: 'Request Details',
                html: `
                    <div class="text-start">
                        <p><strong>Request ID:</strong> #${requestId}</p>
                        <p><strong>Location:</strong> Sample Location</p>
                        <p><strong>Status:</strong> <span class="badge badge-pending">Pending</span></p>
                        <p><strong>Submitted:</strong> 2024-01-15</p>
                    </div>
                `,
                confirmButtonText: 'Close'
            });
        }

        // Logout Confirmation
        function confirmLogout() {
            Swal.fire({
                title: 'Confirm Logout',
                text: 'Are you sure you want to logout?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, logout!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        }
    </script>
</body>
</html>
