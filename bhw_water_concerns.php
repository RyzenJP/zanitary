<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has BHW role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'bhw') {
    header("Location: bhw_login.php");
    exit();
}

$bhw_id = $_SESSION['user_id'];
$bhw_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['username'] ?? '';
$bhw_email = $_SESSION['email'] ?? '';

// Sample water concern reports data
$waterConcernReports = [
    [
        'id' => 'WC001',
        'location' => 'Barangay Plaza',
        'type' => 'Contamination',
        'severity' => 'Critical',
        'status' => 'Investigating',
        'date_reported' => '2024-01-15'
    ],
    [
        'id' => 'WC002',
        'location' => 'Market Area',
        'type' => 'Infrastructure',
        'severity' => 'Medium',
        'status' => 'Pending',
        'date_reported' => '2024-01-12'
    ],
    [
        'id' => 'WC003',
        'location' => 'Residential Area',
        'type' => 'Quality',
        'severity' => 'Low',
        'status' => 'Resolved',
        'date_reported' => '2024-01-08'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Water Concerns - BHW Dashboard</title>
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
            transition: all 0.3s ease;
            overflow-y: auto;
            box-shadow: var(--shadow-sm);
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar.collapsed .sidebar-link span {
            display: none;
        }

        .sidebar.collapsed .sidebar-link {
            justify-content: center;
            padding: 0.75rem;
        }

        .sidebar.collapsed .sidebar-link i {
            margin-right: 0;
            font-size: 1.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
        }

        .sidebar-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        /* Dropdown styles for sidebar */
        .sidebar .dropdown-toggle::after {
            display: none;
        }

        .sidebar .dropdown-menu {
            position: static !important;
            transform: none !important;
            background-color: var(--light-bg);
            border: none;
            border-radius: 0;
            margin: 0;
            padding: 0;
            box-shadow: none;
        }

        .sidebar .dropdown-item {
            padding: 0.75rem 1.5rem 0.75rem 3rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .sidebar .dropdown-item:hover {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }

        .sidebar .dropdown-item i {
            font-size: 0.8rem;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: all 0.3s ease;
        }

        .page-header {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Status badges */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            text-align: center;
            min-width: 90px;
        }

        .status-pending {
            background: var(--warning-color);
            color: white;
        }

        .status-investigating {
            background: var(--primary-color);
            color: white;
        }

        .status-resolved {
            background: var(--success-color);
            color: white;
        }

        .status-critical {
            background: var(--danger-color);
            color: white;
        }

        /* Table styles */
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .table th {
            background-color: var(--light-bg);
            border-bottom: 2px solid var(--border-color);
            font-weight: 600;
            color: var(--text-secondary);
            padding: 1rem 1.25rem;
            text-align: left;
            border: none;
        }

        .table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f8fafc;
        }

        /* Bubble animations */
        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.7;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.3;
            }
        }

        /* Concern type badges */
        .concern-type-badge {
            font-size: 0.7rem;
            padding: 0.4rem 0.6rem;
            border-radius: 0.5rem;
            font-weight: 500;
        }

        .concern-type-contamination { background-color: #e74c3c; color: white; }
        .concern-type-infrastructure { background-color: #3498db; color: white; }
        .concern-type-quality { background-color: #f39c12; color: white; }
        .concern-type-other { background-color: #95a5a6; color: white; }

        /* Form styles */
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
            border-color: var(--danger-color);
            box-shadow: 0 0 0 0.2rem rgba(239, 68, 68, 0.25);
        }

        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                top: 76px;
                left: 0;
                z-index: 1000;
                transform: translateX(-100%);
                height: calc(100vh - 76px);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.5rem 1rem;
            }

            .main-content {
                padding: 1rem;
            }

            .page-header {
                padding: 1.5rem;
            }

            .page-header h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="bhw_dashboard.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - BHW
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <span class="me-3">Welcome, <?= htmlspecialchars($bhw_name, ENT_QUOTES, 'UTF-8') ?></span>
                    <a href="#" class="btn btn-outline-light btn-sm" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to logout from your account?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="bhw_logout.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="bhw_dashboard.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="bhw_water_status.php" class="sidebar-link">
                        <i class="bi bi-droplet"></i>
                        <span>Water Quality Status</span>
                    </a>
                </li>
                <li>
                    <a href="bhw_sanitation_schedules.php" class="sidebar-link">
                        <i class="bi bi-calendar-check"></i>
                        <span>Sanitation Schedules</span>
                    </a>
                </li>
                <li>
                    <a href="bhw_water_concerns.php" class="sidebar-link active">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Report Concerns</span>
                    </a>
                </li>
                <li>
                    <a href="bhw_manage_forms.php" class="sidebar-link">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Manage Assigned Forms</span>
                    </a>
                </li>
                <li class="dropdown">
                    <a href="#" class="sidebar-link dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-clipboard-data"></i>
                        <span>Submit Water Quality Info</span>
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
                </li>
                <li>
                    <a href="bhw_notifications.php" class="sidebar-link">
                        <i class="bi bi-bell"></i>
                        <span>Notifications</span>
                    </a>
                </li>
                <li>
                    <a href="bhw_profile.php" class="sidebar-link">
                        <i class="bi bi-person-circle"></i>
                        <span>Update Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2">Report Water Concerns</h1>
                <p class="mb-0">Report water-related issues and track their resolution status.</p>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
            </div>

            <!-- Report Form Card -->
            <div class="content-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>New Water Concern Report</h2>
                </div>
                <div class="card-body">
                    <form id="waterConcernForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="location" class="form-label">Location of Concern *</label>
                                    <input type="text" class="form-control" id="location" name="location" required 
                                           placeholder="Enter the specific location (e.g., street, barangay)">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="concernType" class="form-label">Type of Concern *</label>
                                    <select class="form-select" id="concernType" name="concernType" required>
                                        <option value="">Select concern type</option>
                                        <option value="contamination">Water Contamination</option>
                                        <option value="infrastructure">Infrastructure Issue</option>
                                        <option value="quality">Water Quality Problem</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="severity" class="form-label">Severity Level *</label>
                                    <select class="form-select" id="severity" name="severity" required>
                                        <option value="">Select severity level</option>
                                        <option value="low">Low - Minor Issue</option>
                                        <option value="medium">Medium - Moderate Issue</option>
                                        <option value="high">High - Serious Issue</option>
                                        <option value="critical">Critical - Emergency</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="affectedArea" class="form-label">Affected Area</label>
                                    <input type="text" class="form-control" id="affectedArea" name="affectedArea" 
                                           placeholder="Number of households/people affected">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="description" class="form-label">Detailed Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required 
                                      placeholder="Please provide a detailed description of the water concern..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="symptoms" class="form-label">Health Symptoms (if any)</label>
                            <textarea class="form-control" id="symptoms" name="symptoms" rows="3" 
                                      placeholder="Describe any health symptoms experienced by affected individuals..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="immediateActions" class="form-label">Immediate Actions Taken</label>
                            <textarea class="form-control" id="immediateActions" name="immediateActions" rows="3" 
                                      placeholder="Describe any immediate actions you have taken..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="contactInfo" class="form-label">Contact Information</label>
                            <input type="text" class="form-control" id="contactInfo" name="contactInfo" 
                                   placeholder="Your contact number for follow-up">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i>Submit Report
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise me-2"></i>Reset Form
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Reports History Card -->
            <div class="content-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-clock-history me-2"></i>Report History</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshReports()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Report ID</th>
                                    <th>Location</th>
                                    <th>Type</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                    <th>Date Reported</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($waterConcernReports as $report): ?>
                                <tr>
                                    <td><strong>#<?= htmlspecialchars($report['id']) ?></strong></td>
                                    <td><?= htmlspecialchars($report['location']) ?></td>
                                    <td>
                                        <span class="concern-type-badge concern-type-<?= strtolower($report['type']) ?>">
                                            <?= htmlspecialchars($report['type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($report['severity']) ?>">
                                            <?= htmlspecialchars($report['severity']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($report['status']) ?>">
                                            <?= htmlspecialchars($report['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($report['date_reported'])) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="viewReport('<?= $report['id'] ?>')" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="editReport('<?= $report['id'] ?>')" title="Edit Report">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const logoutBtn = document.getElementById('logoutBtn');
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));

            // Toggle sidebar
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
            });

            // Logout functionality
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                logoutModal.show();
            });

            // Auto-collapse sidebar on mobile
            function checkScreenSize() {
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('collapsed');
                }
            }

            // Check on load and resize
            checkScreenSize();
            window.addEventListener('resize', checkScreenSize);
        });

        // Form Submission
        document.getElementById('waterConcernForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Submitting...';
            submitBtn.disabled = true;

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Report Submitted!',
                    text: 'Your water concern report has been submitted successfully. We will investigate and take appropriate action.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    this.reset();
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            }, 2000);
        });

        // Function to refresh reports
        function refreshReports() {
            location.reload();
        }

        // Function to view report details
        function viewReport(reportId) {
            Swal.fire({
                title: 'Report Details',
                html: `
                    <div class="text-start">
                        <p><strong>Report ID:</strong> #${reportId}</p>
                        <p><strong>Location:</strong> Sample Location</p>
                        <p><strong>Type:</strong> <span class="concern-type-badge concern-type-contamination">Contamination</span></p>
                        <p><strong>Status:</strong> <span class="status-badge status-investigating">Investigating</span></p>
                        <p><strong>Reported:</strong> 2024-01-15</p>
                        <p><strong>Description:</strong> Sample description of the water concern...</p>
                    </div>
                `,
                confirmButtonText: 'Close'
            });
        }

        // Function to edit report
        function editReport(reportId) {
            alert('Editing report ID: ' + reportId);
        }
    </script>
</body>
</html>
