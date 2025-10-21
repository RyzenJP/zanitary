<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

$client_id = $_SESSION['client_id'];

// Fetch client profile
$client_query = "SELECT * FROM clients WHERE client_id = ?";
$stmt = $conn->prepare($client_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$clientProfile = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Results - Water Sanitation Services</title>
    <?= getCacheControlMetaTags() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="includes/client_sidebar.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        .page-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .page-header .bubble {
            position: absolute;
            bottom: -100px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }

        @keyframes rise {
            0% {
                transform: translateY(0) scale(1);
                opacity: 0.7;
            }
            50% {
                opacity: 1;
            }
            100% {
                transform: translateY(-600px) scale(1.5);
                opacity: 0;
            }
        }

        .content-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 1.25rem 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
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

        .stat-appointments .stat-icon {
            color: var(--primary-color);
        }

        .stat-appointments .stat-number {
            color: var(--primary-color);
        }

        .stat-requests .stat-icon {
            color: var(--success-color);
        }

        .stat-requests .stat-number {
            color: var(--success-color);
        }

        .stat-concerns .stat-icon {
            color: var(--warning-color);
        }

        .stat-concerns .stat-number {
            color: var(--warning-color);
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

        .quality-banner {
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: var(--shadow-md);
        }

        .quality-banner.safe {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1px solid #a7f3d0;
        }

        .quality-banner.warning {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fcd34d;
        }

        .quality-banner.danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 1px solid #fca5a5;
        }

        .quality-banner-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .quality-banner h3 {
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .quality-banner p {
            margin-bottom: 0;
            color: var(--text-secondary);
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }

        .result-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .result-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .result-card.safe {
            border-left: 4px solid var(--success-color);
        }

        .result-card.warning {
            border-left: 4px solid var(--warning-color);
        }

        .result-card.danger {
            border-left: 4px solid var(--danger-color);
        }

        .notification-badge {
            position: relative;
            display: inline-block;
        }

        .notification-badge .badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.5rem 1rem;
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
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="client_dashboard_main.php">
                <i class="bi bi-droplet-half"></i> Water Quality System
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <div class="notification-badge me-3">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="badge" id="notificationCount" style="display: none;">0</span>
                    </div>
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

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <?php include 'includes/client_sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2">Water Quality Results</h1>
                <p class="mb-0">Monitor your water quality and ensure safe drinking water for your household.</p>

                <!-- Bubble Elements -->
                <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
                <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
                <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
                <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
            </div>

            <!-- Water Quality Status Banner -->
            <div class="quality-banner" id="qualityBanner">
                <div class="quality-banner-icon text-success" id="qualityBannerIcon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <h3 id="qualityStatusTitle">Water Quality: Excellent</h3>
                <p id="qualityStatusDescription">Your water is safe for drinking and all household uses</p>
                <div class="mt-3">
                    <small class="text-muted" id="lastUpdateTime">Last updated: Loading...</small>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="stat-card stat-appointments">
                        <div class="stat-icon">
                            <i class="bi bi-droplet"></i>
                        </div>
                        <div class="stat-number" id="currentTds">Loading...</div>
                        <div class="stat-label">TDS (ppm)</div>
                        <div class="mt-2">
                            <small class="text-muted" id="tdsStatusText">Loading...</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card stat-requests">
                        <div class="stat-icon">
                            <i class="bi bi-speedometer2"></i>
                        </div>
                        <div class="stat-number" id="currentTurbidity">Loading...</div>
                        <div class="stat-label">Turbidity (NTU)</div>
                        <div class="mt-2">
                            <small class="text-muted" id="turbidityStatusText">Loading...</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon text-info">
                            <i class="bi bi-activity"></i>
                        </div>
                        <div class="stat-number text-info" id="lastUpdated">Now</div>
                        <div class="stat-label">Last Reading</div>
                        <div class="mt-2">
                            <button class="btn btn-sm btn-outline-info" id="refreshReadings">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Water Quality Trends Chart -->
            <div class="content-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-graph-up me-2"></i>Water Quality Trends</h2>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary btn-sm active" data-days="7">
                            7 Days
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-days="30">
                            30 Days
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-days="90">
                            90 Days
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h5>Total Dissolved Solids (TDS)</h5>
                            <div class="chart-container">
                                <canvas id="tdsChart"></canvas>
                            </div>
                            <div class="text-center mt-3">
                                <h4 class="text-success" id="tdsCurrentValue">Loading...</h4>
                                <span class="badge bg-success" id="tdsStatusBadge">Loading...</span>
                                <p class="text-muted mt-2">Measures dissolved minerals, salts and metals in water</p>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h5>Turbidity Levels</h5>
                            <div class="chart-container">
                                <canvas id="turbidityChart"></canvas>
                            </div>
                            <div class="text-center mt-3">
                                <h4 class="text-warning" id="turbidityCurrentValue">Loading...</h4>
                                <span class="badge bg-warning" id="turbidityStatusBadge">Loading...</span>
                                <p class="text-muted mt-2">Measures cloudiness caused by suspended particles</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Combined Quality Chart -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <h5>Water Quality Overview</h5>
                            <div class="chart-container">
                                <canvas id="qualityOverviewChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Results -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Water Quality Results</h2>
                </div>
                <div class="card-body">
                    <div id="recentResultsContainer">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading recent results...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <?= getClientSideProtectionScript() ?>
    <script>
        // Sidebar toggle functionality
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mainContent = document.querySelector('.main-content');
        const overlay = document.getElementById('overlay');

        // Initialize sidebar state
        function initSidebar() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';

            if (window.innerWidth >= 992) {
                // Desktop view
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('sidebar-collapsed');
                } else {
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('sidebar-collapsed');
                }
                // Always show sidebar on desktop
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            } else {
                // Mobile view - always start with sidebar hidden
                sidebar.classList.remove('show');
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('sidebar-collapsed');
                overlay.classList.remove('show');
            }
        }

        // Toggle sidebar
        sidebarToggle.addEventListener('click', function() {
            if (window.innerWidth >= 992) {
                // Desktop: toggle collapsed state
                const willBeCollapsed = !sidebar.classList.contains('collapsed');
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', willBeCollapsed);
            } else {
                // Mobile: toggle show/hide
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            }
        });

        // Close sidebar when clicking on overlay (mobile)
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Close sidebar when clicking on a link (mobile)
        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                }
            });
        });

        // Initialize sidebar on page load
        document.addEventListener('DOMContentLoaded', initSidebar);

        // Handle window resize
        window.addEventListener('resize', function() {
            initSidebar();

            // If resizing to desktop, ensure sidebar is visible
            if (window.innerWidth >= 992) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
            logoutModal.show();
        });

        // Water Quality Data Functions
        let tdsChart, turbidityChart, qualityOverviewChart;

        async function loadWaterQualityData() {
            try {
                const response = await fetch('api/client_water_quality_data.php?action=get_latest_reading');
                const result = await response.json();
                
                if (result.success && result.data) {
                    updateWaterQualityDisplay(result.data);
                } else {
                    showNoDataState();
                }
            } catch (error) {
                console.error('Error loading water quality data:', error);
                showErrorState();
            }
        }

        function updateWaterQualityDisplay(data) {
            const classification = data.classification;
            
            // Update banner
            const banner = document.getElementById('qualityBanner');
            const bannerIcon = document.getElementById('qualityBannerIcon');
            const statusTitle = document.getElementById('qualityStatusTitle');
            const statusDescription = document.getElementById('qualityStatusDescription');
            const lastUpdateTime = document.getElementById('lastUpdateTime');
            
            // Update banner colors and icons
            banner.className = `quality-banner ${classification.color}`;
            bannerIcon.className = `quality-banner-icon text-${classification.color}`;
            bannerIcon.innerHTML = `<i class="bi bi-${classification.icon}"></i>`;
            
            statusTitle.textContent = `Water Quality: ${classification.status}`;
            statusDescription.textContent = classification.description;
            lastUpdateTime.textContent = `Last updated: ${formatDateTime(data.recorded_at)}`;
            
            // Update statistics cards
            document.getElementById('currentTds').textContent = data.tds_value.toFixed(0);
            document.getElementById('currentTurbidity').textContent = data.turbidity_value.toFixed(1);
            document.getElementById('tdsStatusText').textContent = data.tds_status;
            document.getElementById('turbidityStatusText').textContent = data.turbidity_status;
            document.getElementById('lastUpdated').textContent = 'Now';
            
            // Update chart current values
            document.getElementById('tdsCurrentValue').textContent = `${data.tds_value.toFixed(0)} ppm`;
            document.getElementById('turbidityCurrentValue').textContent = `${data.turbidity_value.toFixed(1)} NTU`;
            document.getElementById('tdsStatusBadge').textContent = data.tds_status;
            document.getElementById('turbidityStatusBadge').textContent = data.turbidity_status;
            
            // Update status badge colors
            const tdsBadge = document.getElementById('tdsStatusBadge');
            const turbidityBadge = document.getElementById('turbidityStatusBadge');
            
            tdsBadge.className = data.tds_status.includes('Excellent') ? 'badge bg-success' : 
                                data.tds_status.includes('Good') ? 'badge bg-warning' : 'badge bg-danger';
            
            turbidityBadge.className = data.turbidity_status.includes('Clear') ? 'badge bg-success' : 
                                      data.turbidity_status.includes('Slightly') ? 'badge bg-warning' : 'badge bg-danger';
            
            // Load chart data
            loadChartData(7);
            
            // Load recent results
            loadRecentResults();
        }

        function showNoDataState() {
            const statusTitle = document.getElementById('qualityStatusTitle');
            const statusDescription = document.getElementById('qualityStatusDescription');
            const lastUpdateTime = document.getElementById('lastUpdateTime');
            
            statusTitle.textContent = 'Water Quality: No Data';
            statusDescription.textContent = 'No water quality readings available yet. Contact your field worker for testing.';
            lastUpdateTime.textContent = 'No recent readings';
            
            // Update statistics with placeholder
            document.getElementById('currentTds').textContent = 'N/A';
            document.getElementById('currentTurbidity').textContent = 'N/A';
            document.getElementById('tdsStatusText').textContent = 'No data';
            document.getElementById('turbidityStatusText').textContent = 'No data';
            
            // Show no data message in recent results
            document.getElementById('recentResultsContainer').innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox display-4 d-block mb-2"></i>
                    <h5>No Water Quality Results</h5>
                    <p>No water quality readings have been recorded yet.</p>
                </div>
            `;
        }

        function showErrorState() {
            const statusTitle = document.getElementById('qualityStatusTitle');
            const statusDescription = document.getElementById('qualityStatusDescription');
            const lastUpdateTime = document.getElementById('lastUpdateTime');
            
            statusTitle.textContent = 'Water Quality: Error';
            statusDescription.textContent = 'Unable to load water quality data. Please try again later.';
            lastUpdateTime.textContent = 'Connection error';
        }

        async function loadChartData(days = 7) {
            try {
                const response = await fetch(`api/client_water_quality_data.php?action=get_chart_data&days=${days}`);
                const result = await response.json();
                
                if (result.success) {
                    updateCharts(result.data);
                }
            } catch (error) {
                console.error('Error loading chart data:', error);
            }
        }

        function updateCharts(chartData) {
            if (!chartData || chartData.labels.length === 0) {
                return;
            }
            
            // Update TDS Chart
            if (tdsChart) {
                tdsChart.destroy();
            }
            const tdsCtx = document.getElementById('tdsChart').getContext('2d');
            tdsChart = new Chart(tdsCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'TDS (ppm)',
                        data: chartData.tds,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'TDS (ppm)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
            
            // Update Turbidity Chart
            if (turbidityChart) {
                turbidityChart.destroy();
            }
            const turbidityCtx = document.getElementById('turbidityChart').getContext('2d');
            turbidityChart = new Chart(turbidityCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Turbidity (NTU)',
                        data: chartData.turbidity,
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Turbidity (NTU)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
            
            // Update Quality Overview Chart
            if (qualityOverviewChart) {
                qualityOverviewChart.destroy();
            }
            const overviewCtx = document.getElementById('qualityOverviewChart').getContext('2d');
            qualityOverviewChart = new Chart(overviewCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'TDS (ppm)',
                            data: chartData.tds,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            yAxisID: 'y'
                        },
                        {
                            label: 'Turbidity (NTU)',
                            data: chartData.turbidity,
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.1)',
                            yAxisID: 'y1'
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
                    scales: {
                        x: {
                            display: true,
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
                        }
                    }
                }
            });
        }

        async function loadRecentResults() {
            try {
                const response = await fetch('api/client_water_quality_data.php?action=get_quality_history');
                const result = await response.json();
                
                if (result.success && result.data.length > 0) {
                    displayRecentResults(result.data);
                } else {
                    document.getElementById('recentResultsContainer').innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                            <h5>No Recent Results</h5>
                            <p>No water quality readings have been recorded yet.</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading recent results:', error);
                document.getElementById('recentResultsContainer').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Error loading recent results. Please try again later.
                    </div>
                `;
            }
        }

        function displayRecentResults(results) {
            const container = document.getElementById('recentResultsContainer');
            let html = '';
            
            results.slice(0, 5).forEach(result => {
                const classification = result.classification;
                const statusClass = classification.color === 'success' ? 'safe' : 
                                  classification.color === 'warning' ? 'warning' : 'danger';
                
                html += `
                    <div class="result-card ${statusClass}">
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <div class="text-center">
                                    <i class="bi bi-${classification.icon} fs-1 text-${classification.color}"></i>
                                    <div class="mt-2">
                                        <span class="badge bg-${classification.color}">${classification.status}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <h6 class="mb-1">${result.location}</h6>
                                <div class="row">
                                    <div class="col-4">
                                        <small class="text-muted">TDS</small>
                                        <div class="fw-bold">${result.tds_value.toFixed(1)} ppm</div>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted">Turbidity</small>
                                        <div class="fw-bold">${result.turbidity_value.toFixed(2)} NTU</div>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted">pH</small>
                                        <div class="fw-bold">${result.ph_value.toFixed(1)}</div>
                                    </div>
                                </div>
                                ${result.remarks ? `<p class="mt-2 mb-0 text-muted"><small>${result.remarks}</small></p>` : ''}
                            </div>
                            <div class="col-md-2 text-end">
                                <small class="text-muted">${formatDateTime(result.recorded_at)}</small>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        function formatDateTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Initialize the dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize water quality data
            loadWaterQualityData();
            
            // Set up refresh button
            const refreshBtn = document.getElementById('refreshReadings');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', loadWaterQualityData);
            }
            
            // Set up chart timeframe buttons
            document.querySelectorAll('[data-days]').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('[data-days]').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    loadChartData(parseInt(this.dataset.days));
                });
            });
        });
    </script>
</body>
</html>