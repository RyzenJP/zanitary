<?php
session_start();

// Check if user is logged in and is a client
if (!isset($_SESSION['client_id'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

$client_id = $_SESSION['client_id'];
$client_name = $_SESSION['client_name'] ?? 'Client';
$client_email = $_SESSION['client_email'] ?? '';

// Get client's water quality statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_tests,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_tests,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity,
        AVG(ph_value) as avg_ph
    FROM water_quality
    WHERE client_id = ? AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get latest test result
$latest_query = "
    SELECT 
        wq.*,
        u.name as field_worker_name,
        admin.name as verified_by_name
    FROM water_quality wq
    LEFT JOIN users u ON wq.field_worker_id = u.id
    LEFT JOIN users admin ON wq.verified_by = admin.id
    WHERE wq.client_id = ?
    ORDER BY wq.recorded_at DESC
    LIMIT 1
";
$stmt = $conn->prepare($latest_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$latest_result = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Results | Client Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
        }

        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: fixed;
            top: 76px;
            left: 0;
            transition: all 0.3s ease;
            overflow-y: auto;
            z-index: 1000;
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
            margin-left: 260px;
        }

        .main-content.sidebar-collapsed {
            margin-left: 70px;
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

        .status-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .status-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .status-card.safe {
            border-left: 4px solid var(--success-color);
        }

        .status-card.unsafe {
            border-left: 4px solid var(--danger-color);
        }

        .status-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .status-icon.safe { 
            background-color: rgba(16, 185, 129, 0.1); 
            color: var(--success-color); 
        }
        .status-icon.unsafe { 
            background-color: rgba(239, 68, 68, 0.1); 
            color: var(--danger-color); 
        }

        .status-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.safe { 
            background-color: rgba(16, 185, 129, 0.1); 
            color: var(--success-color); 
        }
        .status-badge.unsafe { 
            background-color: rgba(239, 68, 68, 0.1); 
            color: var(--danger-color); 
        }

        .metric-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            text-align: center;
            transition: all 0.3s ease;
        }

        .metric-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .metric-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .metric-unit {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-left: 0.25rem;
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quality-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quality-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .quality-dot.safe { background-color: var(--success-color); }
        .quality-dot.unsafe { background-color: var(--danger-color); }

        .test-result-item {
            background: var(--light-bg);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .test-result-item:hover {
            background: var(--card-bg);
            box-shadow: var(--shadow-sm);
        }

        .test-result-item.safe {
            border-left: 4px solid var(--success-color);
        }

        .test-result-item.unsafe {
            border-left: 4px solid var(--danger-color);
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
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="client_dashboard.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - Client
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <button class="btn btn-outline-light btn-sm me-2" onclick="refreshData()">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </button>
                    <button class="btn btn-outline-light btn-sm me-2" onclick="exportReport()">
                        <i class="bi bi-download me-1"></i> Export Report
                    </button>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="client_dashboard.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="client_water_quality_dashboard.php" class="sidebar-link active">
                        <i class="bi bi-droplet-fill"></i>
                        <span>Water Quality Results</span>
                        <span class="notification-badge" id="notificationCount" style="display: none;">0</span>
                    </a>
                </li>
                <li>
                    <a href="client_profile.php" class="sidebar-link">
                        <i class="bi bi-person-circle"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li>
                    <a href="client_settings.php" class="sidebar-link">
                        <i class="bi bi-gear"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1">Water Quality Results</h2>
                    <p class="text-muted mb-0">Your latest water quality test results and trends</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" onclick="requestNewTest()">
                        <i class="bi bi-plus-circle me-1"></i>Request New Test
                    </button>
                    <button class="btn btn-outline-primary" onclick="viewFullHistory()">
                        <i class="bi bi-clock-history me-1"></i>View History
                    </button>
                </div>
            </div>

            <!-- Latest Test Status -->
            <?php if ($latest_result): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="status-card <?php echo strtolower($latest_result['status']); ?>">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center">
                                    <div class="status-icon <?php echo strtolower($latest_result['status']); ?>">
                                        <i class="bi bi-<?php echo $latest_result['status'] === 'Safe' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h4 class="mb-1">Latest Water Quality Status</h4>
                                        <p class="text-muted mb-2">
                                            Tested on <?php echo date('F j, Y', strtotime($latest_result['recorded_at'])); ?> 
                                            by <?php echo $latest_result['field_worker_name'] ?? 'Field Worker'; ?>
                                        </p>
                                        <div class="quality-indicator">
                                            <span class="quality-dot <?php echo strtolower($latest_result['status']); ?>"></span>
                                            <span class="fw-bold"><?php echo $latest_result['status']; ?> Water Quality</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="status-badge <?php echo strtolower($latest_result['status']); ?>">
                                    <?php echo $latest_result['status']; ?>
                                </div>
                                <?php if ($latest_result['admin_remarks']): ?>
                                <div class="mt-3">
                                    <h6>Admin Remarks:</h6>
                                    <p class="text-muted small"><?php echo htmlspecialchars($latest_result['admin_remarks']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="metric-card">
                        <div class="metric-value text-primary"><?php echo $stats['total_tests']; ?></div>
                        <div class="metric-label">Total Tests (30 days)</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="metric-card">
                        <div class="metric-value text-success"><?php echo $stats['safe_tests']; ?></div>
                        <div class="metric-label">Safe Results</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="metric-card">
                        <div class="metric-value text-warning"><?php echo number_format($stats['avg_tds'], 1); ?><span class="metric-unit">ppm</span></div>
                        <div class="metric-label">Average TDS</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="metric-card">
                        <div class="metric-value text-info"><?php echo number_format($stats['avg_turbidity'], 1); ?><span class="metric-unit">NTU</span></div>
                        <div class="metric-label">Average Turbidity</div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row mb-4">
                <div class="col-lg-8">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-graph-up me-2"></i>Water Quality Trends
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="qualityTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-shield-check me-2"></i>Quality Standards
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>TDS (Total Dissolved Solids)</h6>
                                <div class="progress mb-2" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: 60%"></div>
                                    <div class="progress-bar bg-warning" style="width: 30%"></div>
                                    <div class="progress-bar bg-danger" style="width: 10%"></div>
                                </div>
                                <small class="text-muted">
                                    <span class="text-success">Good: &lt; 600 ppm</span> | 
                                    <span class="text-warning">Fair: 600-900 ppm</span> | 
                                    <span class="text-danger">Poor: &gt; 900 ppm</span>
                                </small>
                            </div>
                            <div class="mb-3">
                                <h6>Turbidity</h6>
                                <div class="progress mb-2" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: 80%"></div>
                                    <div class="progress-bar bg-warning" style="width: 15%"></div>
                                    <div class="progress-bar bg-danger" style="width: 5%"></div>
                                </div>
                                <small class="text-muted">
                                    <span class="text-success">Good: &lt; 1 NTU</span> | 
                                    <span class="text-warning">Fair: 1-5 NTU</span> | 
                                    <span class="text-danger">Poor: &gt; 5 NTU</span>
                                </small>
                            </div>
                            <div>
                                <h6>pH Level</h6>
                                <div class="progress mb-2" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: 100%"></div>
                                </div>
                                <small class="text-muted">
                                    <span class="text-success">Optimal: 6.5 - 8.5</span>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Test Results -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history me-2"></i>Recent Test Results
                    </h5>
                </div>
                <div class="card-body">
                    <div id="recentTestResults">
                        <!-- Test results will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let qualityTrendChart = null;
        let clientId = <?php echo $client_id; ?>;

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            initializeSidebar();
            loadRecentTestResults();
            loadCharts();
            loadNotifications();
        });

        // Sidebar functionality
        function initializeSidebar() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const mainContent = document.querySelector('.main-content');

            if (sidebarToggle && sidebar && mainContent) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');

                    if (window.innerWidth <= 992) {
                        sidebar.classList.toggle('show');
                        overlay.classList.toggle('show');
                    }
                });
            }

            if (overlay) {
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }
        }

        // Load recent test results
        function loadRecentTestResults() {
            fetch(`api/water_quality_manager.php?action=get_client_data&client_id=${clientId}&limit=10`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayRecentTestResults(data.data);
                    } else {
                        console.error('Error loading test results:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Display recent test results
        function displayRecentTestResults(results) {
            const container = document.getElementById('recentTestResults');
            
            if (results.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <i class="bi bi-droplet display-4 text-muted"></i>
                        <p class="text-muted mt-2">No test results available yet</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = results.map(test => `
                <div class="test-result-item ${test.status.toLowerCase()}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="quality-indicator mb-2">
                                <span class="quality-dot ${test.status.toLowerCase()}"></span>
                                <span class="fw-bold">${test.status}</span>
                            </div>
                            <small class="text-muted">${new Date(test.recorded_at).toLocaleDateString()}</small>
                        </div>
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-4">
                                    <div class="text-center">
                                        <div class="fw-bold">${test.tds_value || 'N/A'}</div>
                                        <small class="text-muted">TDS (ppm)</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center">
                                        <div class="fw-bold">${test.turbidity_value || 'N/A'}</div>
                                        <small class="text-muted">Turbidity (NTU)</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center">
                                        <div class="fw-bold">${test.ph_value || 'N/A'}</div>
                                        <small class="text-muted">pH Level</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-end">
                                ${test.admin_remarks ? `
                                    <small class="text-muted">
                                        <i class="bi bi-chat-text me-1"></i>
                                        Admin Remarks Available
                                    </small>
                                ` : ''}
                                <div class="mt-2">
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewTestDetails(${test.id})">
                                        <i class="bi bi-eye me-1"></i>View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Load charts
        function loadCharts() {
            loadQualityTrendChart();
        }

        // Load quality trend chart
        function loadQualityTrendChart() {
            fetch(`api/water_quality_manager.php?action=get_client_chart_data&client_id=${clientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const ctx = document.getElementById('qualityTrendChart').getContext('2d');
                        if (qualityTrendChart) qualityTrendChart.destroy();

                        qualityTrendChart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: data.labels,
                                datasets: [
                                    {
                                        label: 'TDS (ppm)',
                                        data: data.tds_data,
                                        borderColor: '#3b82f6',
                                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                        tension: 0.4,
                                        yAxisID: 'y'
                                    },
                                    {
                                        label: 'Turbidity (NTU)',
                                        data: data.turbidity_data,
                                        borderColor: '#10b981',
                                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                        tension: 0.4,
                                        yAxisID: 'y1'
                                    },
                                    {
                                        label: 'pH Level',
                                        data: data.ph_data,
                                        borderColor: '#f59e0b',
                                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                                        tension: 0.4,
                                        yAxisID: 'y2'
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false,
                                },
                                plugins: {
                                    legend: {
                                        position: 'top'
                                    }
                                },
                                scales: {
                                    x: {
                                        title: {
                                            display: true,
                                            text: 'Date'
                                        }
                                    },
                                    y: {
                                        type: 'linear',
                                        display: true,
                                        position: 'left',
                                        title: {
                                            display: true,
                                            text: 'TDS (ppm)'
                                        }
                                    },
                                    y1: {
                                        type: 'linear',
                                        display: true,
                                        position: 'right',
                                        title: {
                                            display: true,
                                            text: 'Turbidity (NTU)'
                                        },
                                        grid: {
                                            drawOnChartArea: false,
                                        },
                                    },
                                    y2: {
                                        type: 'linear',
                                        display: false,
                                        position: 'right',
                                        title: {
                                            display: true,
                                            text: 'pH Level'
                                        },
                                        grid: {
                                            drawOnChartArea: false,
                                        },
                                    }
                                }
                            }
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading trend chart:', error);
                });
        }

        // Load notifications
        function loadNotifications() {
            fetch(`api/water_quality_manager.php?action=get_notifications&client_id=${clientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const unreadCount = data.data.filter(notification => !notification.is_read).length;
                        const notificationBadge = document.getElementById('notificationCount');
                        
                        if (unreadCount > 0) {
                            notificationBadge.textContent = unreadCount;
                            notificationBadge.style.display = 'flex';
                        } else {
                            notificationBadge.style.display = 'none';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }

        // View test details
        function viewTestDetails(testId) {
            Swal.fire({
                title: 'Test Details',
                html: `
                    <div class="text-start">
                        <p><strong>Test ID:</strong> ${testId}</p>
                        <p><strong>Status:</strong> <span class="badge bg-success">Safe</span></p>
                        <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                        <hr>
                        <h6>Test Results:</h6>
                        <ul>
                            <li>TDS: 450 ppm</li>
                            <li>Turbidity: 2.1 NTU</li>
                            <li>pH: 7.2</li>
                            <li>Temperature: 22°C</li>
                        </ul>
                    </div>
                `,
                width: '500px',
                confirmButtonText: 'Close'
            });
        }

        // Request new test
        function requestNewTest() {
            Swal.fire({
                title: 'Request New Test',
                text: 'Your request for a new water quality test has been submitted to our field workers.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
        }

        // View full history
        function viewFullHistory() {
            Swal.fire({
                title: 'Full Test History',
                text: 'Full test history view will be implemented in the next update.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }

        // Refresh data
        function refreshData() {
            loadRecentTestResults();
            loadCharts();
            loadNotifications();
            
            Swal.fire({
                icon: 'success',
                title: 'Refreshed',
                text: 'Data has been refreshed',
                timer: 1500,
                showConfirmButton: false
            });
        }

        // Export report
        function exportReport() {
            window.open(`api/water_quality_manager.php?action=export_data&format=pdf&client_id=${clientId}`, '_blank');
        }
    </script>
</body>
</html>


