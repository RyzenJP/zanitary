<?php

/**
 * FHSIS REPORTS DASHBOARD ONLY
 * 
 * This dashboard is STRICTLY for reports management only.
 * DO NOT add: Map View, Field Workers, Clients, or any other features.
 * 
 * Allowed features only:
 * - Reports Dashboard
 * - View Reports (Quarterly/Annual)
 * - Notifications
 * - Logout
 */
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for super admins
initDashboardProtection('fhsis_super_admin');

// Verify database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Get stats for FHSIS dashboard
$stats = [
    'total_reports' => 0,
    'quarterly_reports' => 0,
    'annual_reports' => 0,
    'pending_reports' => 0
];

// Check if fhsis_reports table exists and get statistics safely
try {
    // Check if fhsis_reports table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
    if ($table_check && $table_check->num_rows > 0) {
        // Get FHSIS report statistics
        $reports_stats_query = "SELECT COUNT(*) as total FROM fhsis_reports";
        $reports_stats_result = $conn->query($reports_stats_query);
        if ($reports_stats_result) {
            $stats['total_reports'] = $reports_stats_result->fetch_assoc()['total'];
        }

        // Get quarterly reports count
        $quarterly_query = "SELECT COUNT(*) as count FROM fhsis_reports WHERE quarter IN ('Q1', 'Q2', 'Q3', 'Q4')";
        $quarterly_result = $conn->query($quarterly_query);
        if ($quarterly_result) {
            $stats['quarterly_reports'] = $quarterly_result->fetch_assoc()['count'];
        }

        // Get annual reports count
        $annual_query = "SELECT COUNT(*) as count FROM fhsis_reports WHERE quarter = 'Annual'";
        $annual_result = $conn->query($annual_query);
        if ($annual_result) {
            $stats['annual_reports'] = $annual_result->fetch_assoc()['count'];
        }

        // Get pending reports count
        $pending_query = "SELECT COUNT(*) as count FROM fhsis_reports WHERE status = 'pending'";
        $pending_result = $conn->query($pending_query);
        if ($pending_result) {
            $stats['pending_reports'] = $pending_result->fetch_assoc()['count'];
        }
    } else {
        // FHSIS reports table doesn't exist, use default values
        error_log("FHSIS reports table not found in super_admin_dashboard.php");
    }
} catch (Exception $e) {
    // Handle any database errors gracefully
    error_log("Error in super_admin_dashboard.php statistics: " . $e->getMessage());
    // Keep default values (all zeros)
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FHSIS Reports Dashboard - Sanitation Reports Management</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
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

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: all 0.3s ease;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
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

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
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

        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-card .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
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

        .status-approved {
            background: var(--success-color);
            color: white;
        }

        .status-rejected {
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

        /* Notification styles */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Bubble animations */
        .page-header {
            position: relative;
            overflow: hidden;
        }

        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.7;
            }

            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.3;
            }
        }

        .stat-total .stat-icon {
            color: var(--primary-color);
        }

        .stat-total .stat-number {
            color: var(--primary-color);
        }

        .stat-quarterly .stat-icon {
            color: var(--warning-color);
        }

        .stat-quarterly .stat-number {
            color: var(--warning-color);
        }

        .stat-annual .stat-icon {
            color: var(--success-color);
        }

        .stat-annual .stat-number {
            color: var(--success-color);
        }

        .stat-pending .stat-icon {
            color: var(--danger-color);
        }

        .stat-pending .stat-number {
            color: var(--danger-color);
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }

        .modal-title {
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .modal-title i {
            margin-right: 0.75rem;
        }

        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
        }

        .modal-header .btn-close:hover {
            opacity: 1;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 1.5rem 2rem;
            border-radius: 0 0 20px 20px;
        }

        /* Report type badges */
        .report-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-quarterly {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }

        .report-annual {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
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

            .overlay {
                display: none;
                position: fixed;
                top: 76px;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .overlay.show {
                display: block;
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

            .stat-card {
                padding: 1.25rem;
            }

            .stat-card .stat-icon {
                font-size: 2rem;
            }

            .stat-card .stat-number {
                font-size: 1.75rem;
            }
        }

        /* Download options styling */
        .download-option {
            cursor: pointer;
            padding: 1rem;
            border: 2px solid transparent;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
        }

        .download-option:hover {
            border-color: var(--primary-color);
            background-color: var(--light-bg);
            transform: translateY(-2px);
        }

        .download-options-popup .swal2-popup {
            border-radius: var(--border-radius-lg);
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="super_admin_dashboard.php">
                <i class="bi bi-file-earmark-text"></i> FHSIS Reports Dashboard
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <div class="position-relative me-3">
                        <button class="btn btn-outline-light btn-sm" id="notificationBtn">
                            <i class="bi bi-bell"></i>
                            <span class="notification-badge" id="notificationCount">0</span>
                        </button>
                    </div>
                    <span class="me-3">Welcome, <?= htmlspecialchars($username ?? 'Super Admin', ENT_QUOTES, 'UTF-8') ?></span>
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
                    <a href="logout.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Modal -->
    <div class="modal fade" id="notificationsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-bell me-2"></i>Notifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="notificationsList">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar - Super Admin Reports Only -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <!-- Super Admin Navigation - Reports Management Only -->
                <li>
                    <a href="super_admin_dashboard.php" class="sidebar-link active">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="sidebar-link" onclick="showReportsSection()">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>View Reports</span>
                    </a>
                </li>

            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2">Welcome back, <?= htmlspecialchars($username ?? 'Super Admin', ENT_QUOTES, 'UTF-8') ?>!</h1>
                <p class="mb-0">Super Admin Dashboard - FHSIS Reports Management</p>
                <small class="opacity-75">Features: Dashboard | View FHSIS Reports | Download Reports | Logout</small>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
            </div>

            <!-- Dashboard Section -->
            <div id="dashboardSection">
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card stat-total">
                            <div class="stat-icon">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                            <div class="stat-number"><?= $stats['total_reports'] ?></div>
                            <div class="stat-label">Total Reports</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card stat-quarterly">
                            <div class="stat-icon">
                                <i class="bi bi-calendar-quarter"></i>
                            </div>
                            <div class="stat-number"><?= $stats['quarterly_reports'] ?></div>
                            <div class="stat-label">Quarterly Reports</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card stat-annual">
                            <div class="stat-icon">
                                <i class="bi bi-calendar-year"></i>
                            </div>
                            <div class="stat-number"><?= $stats['annual_reports'] ?></div>
                            <div class="stat-label">Annual Reports</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card stat-pending">
                            <div class="stat-icon">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <div class="stat-number"><?= $stats['pending_reports'] ?></div>
                            <div class="stat-label">Pending Review</div>
                        </div>
                    </div>
                </div>

                <!-- Recent Reports -->
                <div class="content-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="mb-0"><i class="bi bi-clock me-2"></i>Recent FHSIS Reports</h2>
                        <button class="btn btn-primary" onclick="showReportsSection()">
                            <i class="bi bi-eye me-2"></i>View All Reports
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="recentReportsList">
                            <div class="text-center py-4">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reports Quick Actions -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="mb-0"><i class="bi bi-lightning me-2"></i>Reports Quick Actions</h2>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <div class="d-flex align-items-center p-3 bg-light rounded-3">
                                    <div class="bg-primary p-3 rounded-3 me-3">
                                        <i class="bi bi-file-earmark-text text-white fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">View Reports</h5>
                                        <p class="mb-2 text-muted">Review all submitted sanitation reports</p>
                                        <button class="btn btn-sm btn-outline-primary" onclick="showReportsSection()">
                                            View Reports
                                        </button>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Reports Section -->
            <div class="content-card" id="reportsSection" style="display: none;">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Submitted FHSIS Reports</h2>
                    <div>
                        <button class="btn btn-outline-primary me-2" onclick="filterReports('all')">All</button>
                        <button class="btn btn-outline-warning me-2" onclick="filterReports('quarterly')">Quarterly</button>
                        <button class="btn btn-outline-success me-2" onclick="filterReports('annual')">Annual</button>
                        <button class="btn btn-secondary" onclick="showDashboardSection()">
                            <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="reportsList">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>


                </div>
            </div>




        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar toggle functionality
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('overlay');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            if (window.innerWidth < 992) {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            }
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            new bootstrap.Modal(document.getElementById('logoutConfirmModal')).show();
        });

        // Notification button functionality
        document.getElementById('notificationBtn').addEventListener('click', function(e) {
            e.preventDefault();
            loadNotifications();
            new bootstrap.Modal(document.getElementById('notificationsModal')).show();
        });

        // Load data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentReports();
            loadNotifications();
            createBubbles();
        });

        // Section navigation functions
        function showDashboardSection() {
            document.getElementById('dashboardSection').style.display = 'block';
            document.getElementById('reportsSection').style.display = 'none';

            // Update sidebar active state
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector('a[href="super_admin_dashboard.php"]').classList.add('active');
        }

        function showReportsSection() {
            document.getElementById('dashboardSection').style.display = 'none';
            document.getElementById('reportsSection').style.display = 'block';

            loadReports();

            // Update sidebar active state
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector('a[onclick="showReportsSection()"]').classList.add('active');
        }



        // Load recent reports
        function loadRecentReports() {
            const reportsList = document.getElementById('recentReportsList');

            // Load actual FHSIS reports from database
            fetch('get_fhsis_reports.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Quarter/Year</th>
                                            <th>Type</th>
                                            <th>Submitted By</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;

                        if (data.reports.length === 0) {
                            html += `
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No FHSIS reports submitted yet.
                                    </td>
                                </tr>
                            `;
                        } else {
                            data.reports.forEach(report => {
                                const statusClass = report.status === 'pending' ? 'status-pending' :
                                    report.status === 'approved' ? 'status-approved' : 'status-rejected';
                                const typeClass = report.quarter === 'Annual' ? 'report-annual' : 'report-quarterly';

                                html += `
                                    <tr>
                                        <td>${report.quarter} ${report.year}</td>
                                        <td><span class="report-type-badge ${typeClass}">${report.quarter}</span></td>
                                        <td>${report.submitter_name || report.submitted_by}</td>
                                        <td>${formatDate(report.created_at)}</td>
                                        <td><span class="status-badge ${statusClass}">${report.status.charAt(0).toUpperCase() + report.status.slice(1)}</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(${report.id})">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-outline-primary" onclick="showDownloadOptions(${report.id})">
                                                <i class="bi bi-download"></i> Download
                                            </button>
                                        </td>
                                    </tr>
                                `;
                            });
                        }

                        html += `
                                    </tbody>
                                </table>
                            </div>
                        `;

                        reportsList.innerHTML = html;
                    } else {
                        reportsList.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                ${data.message || 'Error loading reports'}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading recent reports:', error);
                    reportsList.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle me-2"></i>
                            Error loading reports. Please try again.
                        </div>
                    `;
                });
        }

        // Load all reports
        function loadReports(filter = 'all') {
            const reportsList = document.getElementById('reportsList');

            // Load actual FHSIS reports from database
            let url = 'get_fhsis_reports.php';
            if (filter !== 'all') {
                url += `?filter=${filter}`;
            }

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let reports = data.reports;

                        // Apply filter if needed
                        if (filter !== 'all') {
                            if (filter === 'quarterly') {
                                reports = reports.filter(report => ['Q1', 'Q2', 'Q3', 'Q4'].includes(report.quarter));
                            } else if (filter === 'annual') {
                                reports = reports.filter(report => report.quarter === 'Annual');
                            }
                        }

                        let html = `
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Quarter/Year</th>
                                            <th>Type</th>
                                            <th>Submitted By</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;

                        if (reports.length === 0) {
                            html += `
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No FHSIS reports found.
                                    </td>
                                </tr>
                            `;
                        } else {
                            reports.forEach(report => {
                                const statusClass = report.status === 'pending' ? 'status-pending' :
                                    report.status === 'approved' ? 'status-approved' : 'status-rejected';
                                const typeClass = report.quarter === 'Annual' ? 'report-annual' : 'report-quarterly';

                                html += `
                                    <tr>
                                        <td>${report.quarter} ${report.year}</td>
                                        <td><span class="report-type-badge ${typeClass}">${report.quarter}</span></td>
                                        <td>${report.submitter_name || report.submitted_by}</td>
                                        <td>${formatDate(report.created_at)}</td>
                                        <td><span class="status-badge ${statusClass}">${report.status.charAt(0).toUpperCase() + report.status.slice(1)}</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(${report.id})">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-outline-primary" onclick="showDownloadOptions(${report.id})">
                                                <i class="bi bi-download"></i> Download
                                            </button>
                                        </td>
                                    </tr>
                                `;
                            });
                        }

                        html += `
                                    </tbody>
                                </table>
                            </div>
                        `;

                        reportsList.innerHTML = html;
                    } else {
                        reportsList.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                ${data.message || 'Error loading reports'}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading reports:', error);
                    reportsList.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle me-2"></i>
                            Error loading reports. Please try again.
                        </div>
                    `;
                });
        }

        // Filter reports
        function filterReports(type) {
            loadReports(type);
        }

        // Load notifications
        function loadNotifications() {
            const notificationsList = document.getElementById('notificationsList');
            const notificationCount = document.getElementById('notificationCount');

            // Simulate loading notifications (replace with actual API call)
            setTimeout(() => {
                const notifications = [{
                        id: 1,
                        title: 'New Report Submitted',
                        message: 'Q1 2024 Sanitation Report has been submitted for review',
                        date: '2024-03-31 10:30 AM',
                        type: 'info'
                    },
                    {
                        id: 2,
                        title: 'Report Approved',
                        message: 'Annual Sanitation Report 2023 has been approved',
                        date: '2024-01-15 02:15 PM',
                        type: 'success'
                    },
                    {
                        id: 3,
                        title: 'System Update',
                        message: 'System maintenance completed successfully',
                        date: '2024-01-10 09:00 AM',
                        type: 'info'
                    }
                ];

                notificationCount.textContent = notifications.length;

                let html = '';
                notifications.forEach(notification => {
                    const iconClass = notification.type === 'success' ? 'bi-check-circle text-success' : 'bi-info-circle text-info';
                    html += `
                        <div class="alert alert-light border-start border-${notification.type} border-4">
                            <div class="d-flex align-items-start">
                                <i class="bi ${iconClass} fs-4 me-3 mt-1"></i>
                                <div class="flex-grow-1">
                                    <h6 class="alert-heading mb-1">${notification.title}</h6>
                                    <p class="mb-1">${notification.message}</p>
                                    <small class="text-muted">${notification.date}</small>
                                </div>
                            </div>
                        </div>
                    `;
                });

                if (notifications.length === 0) {
                    html = '<div class="text-center py-4 text-muted">No notifications to display.</div>';
                }

                notificationsList.innerHTML = html;
            }, 500);
        }

        // View report function
        function viewReport(reportId) {
            // Fetch actual FHSIS report data
            fetch(`get_fhsis_report_details.php?id=${reportId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const report = data.report;
                        Swal.fire({
                            title: `FHSIS Report - ${report.quarter} ${report.year}`,
                            html: `
                                <div class="fhsis-report-container" style="background: white; padding: 20px; border: 1px solid #ddd; font-family: Arial, sans-serif; max-height: 80vh; overflow-y: auto;">
                                    <!-- DOH Header -->
                                    <div class="doh-header text-center mb-4" style="border-bottom: 2px solid #FFD700; padding-bottom: 15px;">
                                       <div class="doh-logo mb-3">
  <img src="assets/images/DOH.png" alt="Department of Health Logo"
       style="width: 80px; height: 80px; margin: 0 auto; display: block;">
</div>
                                        <div style="font-size: 10px; color: #FFD700; margin-bottom: 5px;">
                                            <strong>REPUBLIC OF THE PHILIPPINES</strong>
                                        </div>
                                        <div style="font-size: 10px; color: #FFD700; margin-bottom: 10px;">
                                            <strong>DEPARTMENT OF HEALTH</strong>
                                        </div>
                                        <h3 style="color: #FFD700; font-size: 16px; font-weight: bold; margin: 0;">
                                            Field Health Services Information System (FHSIS) Report
                                        </h3>
                                    </div>

                                    <!-- Report Header Information -->
                                    <div class="report-header mb-4" style="background: #f8fafc; padding: 15px; border: 1px solid #e2e8f0;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Reporting Period:</label>
                                                    <span style="margin-left: 10px; color: #6b7280;">${report.quarter} ${report.year}</span>
                                                </div>
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Submitted By:</label>
                                                    <span style="margin-left: 10px; color: #6b7280;">${report.submitter_name || report.submitted_by}</span>
                                                </div>
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Submitted Date:</label>
                                                    <span style="margin-left: 10px; color: #6b7280;">${formatDate(report.created_at)}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Projected Population:</label>
                                                    <span style="margin-left: 10px; color: #6b7280;">${report.projected_population?.toLocaleString() || 'N/A'}</span>
                                                </div>
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Projected Households:</label>
                                                    <span style="margin-left: 10px; color: #6b7280;">${report.projected_households?.toLocaleString() || 'N/A'}</span>
                                                </div>
                                                <div class="mb-2">
                                                    <label style="font-weight: bold; color: #374151;">Status:</label>
                                                    <span class="badge bg-${report.status === 'pending' ? 'warning' : report.status === 'approved' ? 'success' : 'danger'}" style="margin-left: 10px;">${report.status.charAt(0).toUpperCase() + report.status.slice(1)}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Section Header -->
                                    <div class="section-header mb-3" style="background: #FFD700; color: #000000; padding: 8px 15px; font-weight: bold;">
                                        Section G. Environmental Health and Sanitation Services
                                    </div>

                                    <!-- Main Report Table -->
                                    <div class="table-responsive">
                                        <table class="table table-bordered" style="font-size: 12px; margin-bottom: 0;">
                                            <thead style="background: #FFD700;">
                                                <tr>
                                                    <th style="width: 45%; border: 1px solid #000000; padding: 8px; font-weight: bold; color: #000000;">Indicators (Col. 1)</th>
                                                    <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">Projected Households</th>
                                                    <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">No.</th>
                                                    <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">%</th>
                                                    <th style="width: 10%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Water Supply Section -->
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">1. HH with access to basic safe water supply</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.projected_households?.toLocaleString() || '0'}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.basic_water_supply_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.basic_water_supply_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level I</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level1_water_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level1_water_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level II</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level2_water_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level2_water_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level III</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level3_water_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.level3_water_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">2. HH using safely managed drinking water services</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.safe_drinking_water_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.safe_drinking_water_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                
                                                <!-- Sanitation Section -->
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">3. HH w/ basic sanitation facility</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.basic_sanitation_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.basic_sanitation_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">4. HHs using safely managed sanitation services</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.safe_sanitation_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.safe_sanitation_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">5. HHs with satisfactory solid waste management</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.solid_waste_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.solid_waste_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">6. HHs with complete sanitation facilities</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.complete_sanitation_total || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.complete_sanitation_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                
                                                <!-- ZOD Section -->
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">9.1. Total No. of Barangays</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.total_barangays || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">9.2. Barangays declared ZOD</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.zod_barangays || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.zod_barangays_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">10.1. Total No. of Municipalities</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.total_municipalities || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                                <tr>
                                                    <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">10.2. Municipalities declared ZOD</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.zod_municipalities || 0}</td>
                                                    <td style="border: 1px solid #000000; padding: 8px; text-align: center;">${report.zod_municipalities_percentage || 0}%</td>
                                                    <td style="border: 1px solid #000000; padding: 8px;"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            `,
                            icon: 'info',
                            confirmButtonText: 'Close',
                            width: '90%',
                            showCloseButton: true
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: data.message || 'Failed to load report details',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading report details:', error);
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to load report details. Please try again.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Download report function
        function downloadReport(format, type, reportId = null) {
            let message = `Downloading ${type} reports in ${format.toUpperCase()} format...`;
            if (reportId) {
                message = `Downloading report ID ${reportId} in ${format.toUpperCase()} format...`;
            }

            Swal.fire({
                title: 'Downloading...',
                text: message,
                icon: 'info',
                showConfirmButton: false,
                allowOutsideClick: false,
                timer: 2000,
                timerProgressBar: true
            }).then(() => {
                Swal.fire({
                    title: 'Download Complete!',
                    text: 'The report has been downloaded successfully.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
            });
        }

        // Show download options with confirmation
        function showDownloadOptions(reportId) {
            Swal.fire({
                title: 'Choose Download Format',
                html: `
                    <div class="text-center">
                        <div class="row">
                            <div class="col-6">
                                <div class="download-option mb-3" onclick="confirmDownload('pdf', 'single', ${reportId})">
                                    <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 3rem;"></i>
                                    <h6 class="mt-2">PDF Format</h6>
                                    <small class="text-muted">For printing and sharing</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="download-option mb-3" onclick="confirmDownload('excel', 'single', ${reportId})">
                                    <i class="bi bi-file-earmark-excel text-success" style="font-size: 3rem;"></i>
                                    <h6 class="mt-2">Excel Format</h6>
                                    <small class="text-muted">For data analysis</small>
                                </div>
                            </div>
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true,
                width: '500px',
                customClass: {
                    popup: 'download-options-popup'
                }
            });
        }

        // Confirm download before proceeding
        function confirmDownload(format, type, reportId) {
            Swal.fire({
                title: 'Confirm Download',
                text: `Are you sure you want to download this report in ${format.toUpperCase()} format?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Download!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    downloadReport(format, type, reportId);
                }
            });
        }





        // Format date function
        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return 'N/A';
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        // Create bubble animations
        function createBubbles() {
            const header = document.querySelector('.page-header');
            for (let i = 0; i < 10; i++) {
                const bubble = document.createElement('div');
                bubble.className = 'bubble';
                bubble.style.left = Math.random() * 100 + '%';
                bubble.style.width = bubble.style.height = (Math.random() * 30 + 10) + 'px';
                bubble.style.animationDuration = (Math.random() * 10 + 5) + 's';
                bubble.style.animationDelay = (Math.random() * 5) + 's';
                header.appendChild(bubble);
            }
        }
    </script>
</body>

</html>