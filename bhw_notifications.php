<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? '';

// Sample notifications data
$notifications = [
    [
        'id' => 1,
        'type' => 'urgent',
        'title' => 'URGENT: Water Quality Test Required',
        'message' => 'Immediate water quality testing required for Brgy. San Antonio deep well. Reports of unusual water taste and color. Please conduct testing within 24 hours.',
        'from' => 'Admin',
        'priority' => 'High Priority',
        'status' => 'Action Required',
        'time' => '2 hours ago',
        'unread' => true
    ],
    [
        'id' => 2,
        'type' => 'task',
        'title' => 'Task Reminder: Monthly Report Due',
        'message' => 'Monthly activity report for March 2024 is due on March 31st. Please ensure all data is complete and submitted on time.',
        'from' => 'Admin',
        'priority' => 'Medium Priority',
        'status' => 'Deadline: March 31',
        'time' => '1 day ago',
        'unread' => true
    ],
    [
        'id' => 3,
        'type' => 'instruction',
        'title' => 'Updated Testing Protocol',
        'message' => 'New water quality testing protocol has been implemented. Please review the updated procedures before conducting any tests.',
        'from' => 'Admin',
        'priority' => 'Important',
        'status' => 'Protocol Update',
        'time' => '2 days ago',
        'unread' => false
    ],
    [
        'id' => 4,
        'type' => 'success',
        'title' => 'Report Approved',
        'message' => 'Your February 2024 monthly report has been approved. Great work on the comprehensive data collection and analysis.',
        'from' => 'Admin',
        'priority' => 'Approved',
        'status' => 'February Report',
        'time' => '3 days ago',
        'unread' => false
    ],
    [
        'id' => 5,
        'type' => 'task',
        'title' => 'Community Health Assessment',
        'message' => 'Schedule community health assessment for Brgy. San Jose. Coordinate with local health center for proper scheduling.',
        'from' => 'Admin',
        'priority' => 'Medium Priority',
        'status' => 'Scheduling Required',
        'time' => '1 week ago',
        'unread' => false
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - BHW Dashboard</title>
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
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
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

        /* Notification styles */
        .notification-item {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
        }

        .notification-item.unread {
            background: #f0f9ff;
            border-left-color: var(--primary-color);
        }

        .notification-item.urgent {
            background: #fef2f2;
            border-left-color: var(--danger-color);
        }

        .notification-item.warning {
            background: #fffbeb;
            border-left-color: var(--warning-color);
        }

        .notification-item.success {
            background: #f0fdf4;
            border-left-color: var(--success-color);
        }

        .notification-type {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .notification-type.urgent {
            background: var(--danger-color);
        }

        .notification-type.warning {
            background: var(--warning-color);
            color: #000;
        }

        .notification-type.success {
            background: var(--success-color);
        }

        .notification-badge {
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
        }

        /* Filter buttons */
        .filter-buttons {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .filter-btn {
            background: var(--light-bg);
            border: 2px solid var(--border-color);
            color: var(--text-secondary);
            border-radius: 50px;
            padding: 0.5rem 1.5rem;
            margin: 0.25rem;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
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
                    <a href="bhw_notifications.php" class="sidebar-link active position-relative">
                        <i class="bi bi-bell"></i>
                        <span>Notifications</span>
                        <span class="notification-badge">3</span>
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
                <h1 class="mb-2">Notifications</h1>
                <p class="mb-0">Task reminders and instructions from admin</p>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
            </div>

            <!-- Filter Buttons -->
            <div class="filter-buttons">
                <div class="d-flex flex-wrap">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="urgent">Urgent</button>
                    <button class="filter-btn" data-filter="task">Task Reminders</button>
                    <button class="filter-btn" data-filter="instruction">Instructions</button>
                    <button class="filter-btn" data-filter="unread">Unread</button>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="content-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-bell me-2"></i>Recent Notifications</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="markAllRead()">
                            <i class="bi bi-check2-all"></i> Mark All Read
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="refreshNotifications()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?= $notification['unread'] ? 'unread' : '' ?> <?= $notification['type'] ?>" data-type="<?= $notification['type'] ?>">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center">
                                <?php if ($notification['type'] === 'urgent'): ?>
                                    <i class="bi bi-exclamation-triangle text-danger me-3 fs-4"></i>
                                <?php elseif ($notification['type'] === 'task'): ?>
                                    <i class="bi bi-list-task text-primary me-3 fs-4"></i>
                                <?php elseif ($notification['type'] === 'instruction'): ?>
                                    <i class="bi bi-info-circle text-warning me-3 fs-4"></i>
                                <?php elseif ($notification['type'] === 'success'): ?>
                                    <i class="bi bi-check-circle text-success me-3 fs-4"></i>
                                <?php else: ?>
                                    <i class="bi bi-bell text-secondary me-3 fs-4"></i>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($notification['title']) ?></h6>
                                    <small class="text-muted">From: <?= htmlspecialchars($notification['from']) ?></small>
                                </div>
                            </div>
                            <span class="notification-type <?= $notification['type'] ?>"><?= ucfirst($notification['type']) ?></span>
                        </div>
                        <p class="text-muted mb-3"><?= htmlspecialchars($notification['message']) ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary"><?= htmlspecialchars($notification['priority']) ?></span>
                                <span class="badge bg-info"><?= htmlspecialchars($notification['status']) ?></span>
                            </div>
                            <small class="text-muted"><?= htmlspecialchars($notification['time']) ?></small>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-sm btn-outline-primary me-2" onclick="viewNotification(<?= $notification['id'] ?>)" title="View Details">
                                <i class="bi bi-eye"></i> View Details
                            </button>
                            <?php if ($notification['unread']): ?>
                            <button class="btn btn-sm btn-success" onclick="markAsRead(<?= $notification['id'] ?>)" title="Mark as Read">
                                <i class="bi bi-check"></i> Mark Read
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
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

            // Filter functionality
            const filterBtns = document.querySelectorAll('.filter-btn');
            const notificationItems = document.querySelectorAll('.notification-item');

            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterBtns.forEach(b => b.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');

                    const filter = this.getAttribute('data-filter');

                    notificationItems.forEach(item => {
                        if (filter === 'all') {
                            item.style.display = 'block';
                        } else if (filter === 'unread') {
                            item.style.display = item.classList.contains('unread') ? 'block' : 'none';
                        } else {
                            item.style.display = item.getAttribute('data-type') === filter ? 'block' : 'none';
                        }
                    });
                });
            });
        });

        // Notification functions
        function markAsRead(id) {
            const notification = document.querySelector(`[onclick="markAsRead(${id})"]`).closest('.notification-item');
            notification.classList.remove('unread');
            updateNotificationBadge();
        }

        function markAllRead() {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            updateNotificationBadge();
        }

        function updateNotificationBadge() {
            const unreadCount = document.querySelectorAll('.notification-item.unread').length;
            const badge = document.querySelector('.notification-badge');
            if (unreadCount === 0) {
                badge.style.display = 'none';
            } else {
                badge.textContent = unreadCount;
                badge.style.display = 'block';
            }
        }

        function viewNotification(id) {
            alert('Viewing notification #' + id);
        }

        function refreshNotifications() {
            location.reload();
        }
    </script>
</body>
</html>
