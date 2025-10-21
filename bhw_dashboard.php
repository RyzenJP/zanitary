<?php
session_start();
require_once 'db.php';
require_once 'includes/auth_middleware.php';

// Check if user is logged in and has BHW role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'bhw') {
    header("Location: bhw_login.php");
    exit();
}

$bhw_id = $_SESSION['user_id'];
$bhw_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['username'] ?? '';
$bhw_email = $_SESSION['email'] ?? '';

// Get current date
$current_date = date('l, F j, Y');

// Fetch BHW data
$bhwProfile = null;
$waterQualityReports = [];
$sanitationSchedules = [];
$pendingRequests = [];
$notifications = [];

try {
    // Get BHW profile from users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'bhw'");
    $stmt->bind_param("i", $bhw_id);
    $stmt->execute();
    $bhwProfile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Get water quality reports from markers table
    $waterQualityQuery = "
        SELECT id, address, location_name, status, created_at, updated_at 
        FROM markers 
        WHERE status IN ('pending', 'in-progress', 'completed') 
        ORDER BY updated_at DESC 
        LIMIT 10
    ";
    $waterQualityResult = $conn->query($waterQualityQuery);
    $waterQualityReports = [];
    if ($waterQualityResult) {
        while ($row = $waterQualityResult->fetch_assoc()) {
            $waterQualityReports[] = [
                'id' => $row['id'],
                'location' => $row['address'] ?: $row['location_name'] ?: "Location #" . $row['id'],
                'status' => ucfirst($row['status']),
                'date' => date('Y-m-d', strtotime($row['updated_at'] ?: $row['created_at']))
            ];
        }
    }
    
    // Get sanitation schedules from markers table
    $sanitationQuery = "
        SELECT id, address, location_name, scheduled_date, status 
        FROM markers 
        WHERE scheduled_date IS NOT NULL 
        ORDER BY scheduled_date ASC 
        LIMIT 10
    ";
    $sanitationResult = $conn->query($sanitationQuery);
    $sanitationSchedules = [];
    if ($sanitationResult) {
        while ($row = $sanitationResult->fetch_assoc()) {
            $sanitationSchedules[] = [
                'id' => $row['id'],
                'location' => $row['address'] ?: $row['location_name'] ?: "Location #" . $row['id'],
                'date' => date('Y-m-d', strtotime($row['scheduled_date'])),
                'time' => date('h:i A', strtotime($row['scheduled_date'])),
                'status' => ucfirst($row['status'])
            ];
        }
    }
    
    // Get pending requests from concerns table
    $requestsQuery = "
        SELECT id, concern_type, location, created_at, status 
        FROM concerns 
        WHERE status IN ('pending', 'under_review') 
        ORDER BY created_at DESC 
        LIMIT 10
    ";
    $requestsResult = $conn->query($requestsQuery);
    $pendingRequests = [];
    if ($requestsResult) {
        while ($row = $requestsResult->fetch_assoc()) {
            $pendingRequests[] = [
                'id' => $row['id'],
                'type' => ucfirst(str_replace('_', ' ', $row['concern_type'])),
                'location' => $row['location'],
                'date' => date('Y-m-d', strtotime($row['created_at'])),
                'status' => ucfirst(str_replace('_', ' ', $row['status']))
            ];
        }
    }
    
    // Get notifications from notifications table
    $notificationsQuery = "
        SELECT id, title, message, notification_type, created_at 
        FROM notifications 
        WHERE notification_type IN ('task_status_update', 'water_quality_alert', 'sanitation_reminder') 
        ORDER BY created_at DESC 
        LIMIT 10
    ";
    $notificationsResult = $conn->query($notificationsQuery);
    $notifications = [];
    if ($notificationsResult) {
        while ($row = $notificationsResult->fetch_assoc()) {
            $notifications[] = [
                'id' => $row['id'],
                'message' => $row['message'],
                'title' => $row['title'],
                'date' => date('Y-m-d', strtotime($row['created_at'])),
                'type' => $row['notification_type']
            ];
        }
    }
    
} catch (Exception $e) {
    error_log("Error fetching BHW data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BHW Dashboard - Water Sanitation Services</title>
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
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }

        .status-ongoing {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #3b82f6;
        }

        .status-done {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .status-good {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .status-fair {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }

        .status-poor {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }

        .status-scheduled {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #3b82f6;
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
            0%, 100% {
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

        .stat-pending .stat-icon {
            color: var(--warning-color);
        }

        .stat-pending .stat-number {
            color: var(--warning-color);
        }

        .stat-ongoing .stat-icon {
            color: var(--primary-color);
        }

        .stat-ongoing .stat-number {
            color: var(--primary-color);
        }

        .stat-completed .stat-icon {
            color: var(--success-color);
        }

        .stat-completed .stat-number {
            color: var(--success-color);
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

        /* Responsive */
        @media (max-width: 991px) {
            .sidebar {
                position: fixed;
                left: -100%;
                z-index: 1000;
                width: 260px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .stat-card .stat-number {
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
                <i class="bi bi-droplet-half"></i> BHW Portal - Water Quality System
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
                    <a href="bhw_dashboard.php" class="sidebar-link active">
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
                    <a href="bhw_water_concerns.php" class="sidebar-link">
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
                <h1 class="mb-2">Welcome back, <?= htmlspecialchars($bhw_name, ENT_QUOTES, 'UTF-8') ?>!</h1>
                <p class="mb-0">Monitor water quality status and manage sanitation activities in your area.</p>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 100px; height: 100px; animation-duration: 12s;"></div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-total">
                        <div class="stat-icon">
                            <i class="bi bi-droplet"></i>
                        </div>
                        <div class="stat-number"><?= count($waterQualityReports) ?></div>
                        <div class="stat-label">Water Quality Reports</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-pending">
                        <div class="stat-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div class="stat-number"><?= count($sanitationSchedules) ?></div>
                        <div class="stat-label">Sanitation Schedules</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-ongoing">
                        <div class="stat-icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="stat-number"><?= count($pendingRequests) ?></div>
                        <div class="stat-label">Pending Requests</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-completed">
                        <div class="stat-icon">
                            <i class="bi bi-bell"></i>
                        </div>
                        <div class="stat-number"><?= count($notifications) ?></div>
                        <div class="stat-label">Notifications</div>
                    </div>
                </div>
            </div>

            <!-- Main Content Row -->
            <div class="row">
                <!-- Water Quality Status -->
                <div class="col-lg-6 mb-4">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-droplet me-2"></i>
                                Water Quality Status in Area
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Location</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($waterQualityReports, 0, 5) as $report): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($report['location']) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= strtolower($report['status']) ?>">
                                                    <?= htmlspecialchars($report['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y', strtotime($report['date'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="bhw_water_status.php" class="btn btn-primary">
                                    <i class="bi bi-eye me-2"></i>
                                    View All Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sanitation Schedules -->
                <div class="col-lg-6 mb-4">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-calendar-check me-2"></i>
                                Sanitation Schedules
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Location</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($sanitationSchedules, 0, 5) as $schedule): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($schedule['location']) ?></td>
                                            <td><?= date('M j, Y', strtotime($schedule['date'])) ?> at <?= $schedule['time'] ?></td>
                                            <td>
                                                <span class="status-badge status-<?= strtolower($schedule['status']) ?>">
                                                    <?= htmlspecialchars($schedule['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="bhw_sanitation_schedules.php" class="btn btn-primary">
                                    <i class="bi bi-calendar-plus me-2"></i>
                                    View All Schedules
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Notifications -->
                <div class="col-lg-6 mb-4">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-bell me-2"></i>
                                Recent Notifications
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Message</th>
                                            <th>Date</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($notifications, 0, 5) as $notification): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($notification['message']) ?></td>
                                            <td><?= date('M j, Y', strtotime($notification['date'])) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $notification['type'] ?>">
                                                    <?= ucfirst(htmlspecialchars($notification['type'])) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="bhw_notifications.php" class="btn btn-primary">
                                    <i class="bi bi-bell me-2"></i>
                                    View All Notifications
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-lg-6 mb-4">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-lightning me-2"></i>
                                Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <a href="bhw_water_testing_request.php" class="btn btn-primary w-100">
                                        <i class="bi bi-clipboard-check me-2"></i>
                                        Request Water Testing
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="bhw_water_concerns.php" class="btn btn-warning w-100">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        Report Concerns
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="bhw_profile.php" class="btn btn-success w-100">
                                        <i class="bi bi-person-circle me-2"></i>
                                        Update Profile
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="bhw_forms.php" class="btn btn-info w-100">
                                        <i class="bi bi-file-earmark-text me-2"></i>
                                        Manage Forms
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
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
    </script>
</body>
</html>
