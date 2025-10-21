<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? '';

// Sample sanitation schedules data
$sanitationSchedules = [
    [
        'id' => 1,
        'location' => 'Barangay Poblacion',
        'date' => '2024-01-20',
        'time' => '09:00 AM',
        'type' => 'Water System Maintenance',
        'status' => 'Scheduled',
        'description' => 'Regular maintenance of water distribution system'
    ],
    [
        'id' => 2,
        'location' => 'Barangay Sagasa',
        'date' => '2024-01-22',
        'time' => '10:00 AM',
        'type' => 'Water Quality Testing',
        'status' => 'Scheduled',
        'description' => 'Monthly water quality assessment'
    ],
    [
        'id' => 3,
        'location' => 'Barangay Ma-ao',
        'date' => '2024-01-25',
        'time' => '02:00 PM',
        'type' => 'Sanitation Inspection',
        'status' => 'Pending',
        'description' => 'Inspection of sanitation facilities'
    ],
    [
        'id' => 4,
        'location' => 'Barangay Granada',
        'date' => '2024-01-28',
        'time' => '08:00 AM',
        'type' => 'Emergency Response',
        'status' => 'Confirmed',
        'description' => 'Emergency water quality assessment'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanitation Schedules - BHW Dashboard</title>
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

        .status-scheduled {
            background: var(--primary-color);
            color: white;
        }

        .status-pending {
            background: var(--warning-color);
            color: white;
        }

        .status-confirmed {
            background: var(--success-color);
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

        /* Schedule cards */
        .schedule-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            height: 100%;
        }

        .schedule-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .schedule-card .schedule-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .schedule-card .schedule-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .schedule-card .schedule-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .schedule-today .schedule-icon,
        .schedule-today .schedule-value {
            color: var(--primary-color);
        }

        .schedule-upcoming .schedule-icon,
        .schedule-upcoming .schedule-value {
            color: var(--warning-color);
        }

        .schedule-completed .schedule-icon,
        .schedule-completed .schedule-value {
            color: var(--success-color);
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
                    <a href="bhw_sanitation_schedules.php" class="sidebar-link active">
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
                <h1 class="mb-2">Sanitation Schedules</h1>
                <p class="mb-0">View and manage scheduled sanitation activities in your area.</p>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
            </div>

            <!-- Schedule Overview Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="schedule-card schedule-today">
                        <div class="schedule-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div class="schedule-value">1</div>
                        <div class="schedule-label">Today's Schedules</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="schedule-card schedule-upcoming">
                        <div class="schedule-icon">
                            <i class="bi bi-calendar-week"></i>
                        </div>
                        <div class="schedule-value">3</div>
                        <div class="schedule-label">Upcoming Schedules</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="schedule-card schedule-completed">
                        <div class="schedule-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="schedule-value">12</div>
                        <div class="schedule-label">Completed This Month</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="schedule-card">
                        <div class="schedule-icon">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div class="schedule-value">4</div>
                        <div class="schedule-label">Total Active</div>
                    </div>
                </div>
            </div>

            <!-- Sanitation Schedules Table -->
            <div class="content-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Sanitation Schedules</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshSchedules()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                            <i class="bi bi-plus-circle"></i> Add Schedule
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Location</th>
                                    <th>Type</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sanitationSchedules as $schedule): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($schedule['location']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($schedule['type']) ?></td>
                                    <td>
                                        <?= date('M j, Y', strtotime($schedule['date'])) ?><br>
                                        <small class="text-muted"><?= $schedule['time'] ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($schedule['status']) ?>">
                                            <?= htmlspecialchars($schedule['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($schedule['description']) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="viewSchedule(<?= $schedule['id'] ?>)" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-success" onclick="confirmSchedule(<?= $schedule['id'] ?>)" title="Confirm">
                                                <i class="bi bi-check"></i>
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="editSchedule(<?= $schedule['id'] ?>)" title="Edit">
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

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Sanitation Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addScheduleForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location</label>
                                <select class="form-select" id="location" name="location" required>
                                    <option value="">Select Location</option>
                                    <option value="Barangay Poblacion">Barangay Poblacion</option>
                                    <option value="Barangay Sagasa">Barangay Sagasa</option>
                                    <option value="Barangay Ma-ao">Barangay Ma-ao</option>
                                    <option value="Barangay Granada">Barangay Granada</option>
                                    <option value="Barangay Taculing">Barangay Taculing</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="type" class="form-label">Activity Type</label>
                                <select class="form-select" id="type" name="type" required>
                                    <option value="">Select Type</option>
                                    <option value="Water System Maintenance">Water System Maintenance</option>
                                    <option value="Water Quality Testing">Water Quality Testing</option>
                                    <option value="Sanitation Inspection">Sanitation Inspection</option>
                                    <option value="Emergency Response">Emergency Response</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="scheduleDate" class="form-label">Date</label>
                                <input type="date" class="form-control" id="scheduleDate" name="scheduleDate" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="scheduleTime" class="form-label">Time</label>
                                <input type="time" class="form-control" id="scheduleTime" name="scheduleTime" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Describe the scheduled activity..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="addScheduleForm" class="btn btn-primary">Save Schedule</button>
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

        // Function to refresh schedules
        function refreshSchedules() {
            location.reload();
        }

        // Function to view schedule
        function viewSchedule(id) {
            alert('Viewing schedule ID: ' + id);
        }

        // Function to confirm schedule
        function confirmSchedule(id) {
            if (confirm('Are you sure you want to confirm this schedule?')) {
                alert('Schedule confirmed!');
            }
        }

        // Function to edit schedule
        function editSchedule(id) {
            alert('Editing schedule ID: ' + id);
        }

        // Form submission
        document.getElementById('addScheduleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Schedule added successfully!');
            bootstrap.Modal.getInstance(document.getElementById('addScheduleModal')).hide();
        });
    </script>
</body>
</html>
