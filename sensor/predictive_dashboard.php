<?php
// Field Worker Only Access
include 'auth_check.php';

$role = $_SESSION['role'];
$username = $_SESSION['username'];

include '../db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Predictive Water Quality Dashboard | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/date-fns@2.29.3/index.min.js"></script>
    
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

        .sidebar-link .ms-auto {
            margin-left: auto;
        }

        #fieldWorkerSubmenu {
            transition: all 0.3s ease;
        }

        #fieldWorkerSubmenu .sidebar-link {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        #fieldWorkerSubmenu .sidebar-link:hover {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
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

        .prediction-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        
        .alert-card {
            border-radius: 10px;
            border-left: 5px solid;
            margin-bottom: 15px;
        }
        
        .alert-critical {
            border-left-color: #dc3545;
            background-color: #f8d7da;
        }
        
        .alert-warning {
            border-left-color: #ffc107;
            background-color: #fff3cd;
        }
        
        .trend-indicator {
            font-size: 1.5em;
            margin-left: 10px;
        }
        
        .trend-up { color: #dc3545; }
        .trend-down { color: #28a745; }
        .trend-stable { color: #6c757d; }
        
        .prediction-value {
            font-size: 2em;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .confidence-interval {
            font-size: 0.9em;
            opacity: 0.8;
        }
        
        .quality-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .quality-excellent { background-color: #28a745; color: white; }
        .quality-good { background-color: #17a2b8; color: white; }
        .quality-fair { background-color: #ffc107; color: black; }
        .quality-poor { background-color: #fd7e14; color: white; }
        .quality-unsafe { background-color: #dc3545; color: white; }
        
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 30px;
        }
        
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 50px;
        }
        
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .risk-meter {
            width: 100%;
            height: 20px;
            background-color: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .risk-fill {
            height: 100%;
            transition: width 0.5s ease;
            border-radius: 10px;
        }
        
        .risk-low { background-color: #28a745; }
        .risk-medium { background-color: #ffc107; }
        .risk-high { background-color: #dc3545; }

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
            <a class="navbar-brand text-white fw-bold" href="../dashboard.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - Admin
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <button class="btn btn-outline-light btn-sm me-2" onclick="refreshPredictions()">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </button>
                    <button class="btn btn-outline-light btn-sm me-2" onclick="exportData()">
                        <i class="bi bi-download me-1"></i> Export
                    </button>
                    <a href="#" class="btn btn-outline-light btn-sm" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Add this modal for logout confirmation -->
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
                    <a href="../logout.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="../dashboard.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="../map.php" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Map View</span>
                    </a>
                </li>
                <li>
                    <a href="device/tds/dashboard.php" class="sidebar-link">
                        <i class="bi bi-droplet-fill"></i>
                        <span>Water Quality</span>
                    </a>
                </li>
                <li>
                    <a href="../client.php" class="sidebar-link">
                        <i class="bi bi-geo-alt"></i>
                        <span>Clients</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="sidebar-link" onclick="toggleFieldWorkerSubmenu()">
                        <i class="bi bi-people"></i>
                        <span>Field Workers</span>
                        <i class="bi bi-chevron-down ms-auto" id="fieldWorkerChevron"></i>
                    </a>
                    <ul class="list-unstyled ms-3 mt-2" style="display: none;" id="fieldWorkerSubmenu">
                        <li>
                            <a href="../dashboard.php?section=fieldworkers" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                <i class="bi bi-list-ul me-2"></i>
                                <span>Manage Field Workers</span>
                            </a>
                        </li>
                        <li>
                            <a href="../dashboard.php?section=fieldworkers&action=add" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                <i class="bi bi-person-plus me-2"></i>
                                <span>Add New Field Worker</span>
                            </a>
                        </li>
                        <li>
                            <a href="../dashboard.php?section=fieldworkers&action=permissions" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                <i class="bi bi-shield-check me-2"></i>
                                <span>Manage Permissions</span>
                            </a>
                        </li>
                        <li>
                            <a href="../dashboard.php?section=fieldworkers&action=assignments" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                <i class="bi bi-clipboard-task me-2"></i>
                                <span>Task Assignments</span>
                            </a>
                        </li>
                        <li>
                            <a href="../dashboard.php?section=fieldworkers&action=reports" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                <i class="bi bi-graph-up me-2"></i>
                                <span>Field Worker Reports</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="../settings.php" class="sidebar-link">
                        <i class="bi bi-gear"></i>
                        <span>Settings</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="sidebar-link active">
                        <i class="bi bi-graph-up-arrow"></i>
                        <span>Predictive Analytics</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="sidebar-link" onclick="showFHSISReportSection()">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>FHSIS Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading predictions...</span>
            </div>
            <p class="mt-2">Generating AI predictions...</p>
        </div>

        <!-- Main Content -->
        <div id="mainContent" style="display: none;">
            <!-- Prediction Controls -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-cog me-2"></i>Prediction Settings
                            </h5>
                            <div class="row">
                                <div class="col-md-3">
                                    <label for="horizonSelect" class="form-label">Prediction Horizon</label>
                                    <select class="form-select" id="horizonSelect" onchange="updatePredictions()">
                                        <option value="1">1 Hour Ahead</option>
                                        <option value="6" selected>6 Hours Ahead</option>
                                        <option value="12">12 Hours Ahead</option>
                                        <option value="24">24 Hours Ahead</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateInterval" class="form-label">Auto Refresh</label>
                                    <select class="form-select" id="updateInterval" onchange="setAutoRefresh()">
                                        <option value="0">Manual</option>
                                        <option value="30000">30 seconds</option>
                                        <option value="60000" selected>1 minute</option>
                                        <option value="300000">5 minutes</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-end h-100">
                                        <button class="btn btn-primary me-2" onclick="updatePredictions()">
                                            <i class="fas fa-play"></i> Generate Predictions
                                        </button>
                                        <button class="btn btn-outline-secondary" onclick="showModelInfo()">
                                            <i class="fas fa-info-circle"></i> Model Info
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Status & Predictions -->
            <div class="row">
                <!-- TDS Predictions -->
                <div class="col-lg-6">
                    <div class="prediction-card">
                        <h4><i class="fas fa-tint me-2"></i>TDS Predictions</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="text-center">
                                    <h6>Current</h6>
                                    <div class="prediction-value" id="currentTDS">--</div>
                                    <small>ppm</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <h6>Predicted</h6>
                                    <div class="prediction-value" id="predictedTDS">--</div>
                                    <small>ppm</small>
                                    <div class="trend-indicator" id="tdsTrend">--</div>
                                </div>
                            </div>
                        </div>
                        <div class="confidence-interval" id="tdsConfidence">
                            Confidence: -- to -- ppm
                        </div>
                    </div>
                </div>

                <!-- Turbidity Predictions -->
                <div class="col-lg-6">
                    <div class="prediction-card">
                        <h4><i class="fas fa-eye me-2"></i>Turbidity Predictions</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="text-center">
                                    <h6>Current</h6>
                                    <div class="prediction-value" id="currentTurbidity">--</div>
                                    <small>NTU</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <h6>Predicted</h6>
                                    <div class="prediction-value" id="predictedTurbidity">--</div>
                                    <small>NTU</small>
                                    <div class="trend-indicator" id="turbidityTrend">--</div>
                                </div>
                            </div>
                        </div>
                        <div class="confidence-interval" id="turbidityConfidence">
                            Confidence: -- to -- NTU
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quality Assessment & Risk -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="metric-card">
                        <h5><i class="fas fa-shield-alt me-2"></i>Water Quality Assessment</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Predicted Quality</h6>
                                <span class="quality-badge" id="predictedQuality">--</span>
                                <div class="mt-2">
                                    <small>Confidence: <span id="qualityConfidence">--</span>%</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Contamination Risk</h6>
                                <div class="risk-meter">
                                    <div class="risk-fill" id="riskMeter" style="width: 0%"></div>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <small>Low</small>
                                    <span id="riskScore">--</span>
                                    <small>High</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="metric-card">
                        <h5><i class="fas fa-clock me-2"></i>Prediction Info</h5>
                        <p><strong>Horizon:</strong> <span id="predictionHorizon">--</span></p>
                        <p><strong>Last Updated:</strong> <span id="lastUpdated">--</span></p>
                        <p><strong>Model Status:</strong> <span class="badge bg-success">Active</span></p>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <div class="row">
                <div class="col-12">
                    <div class="metric-card">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>AI Alerts</h5>
                        <div id="alertsContainer">
                            <!-- Alerts will be populated here -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Prediction Charts -->
            <div class="row">
                <div class="col-lg-6">
                    <div class="metric-card">
                        <h5><i class="fas fa-chart-line me-2"></i>TDS Trend</h5>
                        <div class="chart-container">
                            <canvas id="tdsChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="metric-card">
                        <h5><i class="fas fa-wave-square me-2"></i>Turbidity Trend</h5>
                        <div class="chart-container">
                            <canvas id="turbidityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <!-- Model Info Modal -->
    <div class="modal fade" id="modelInfoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-brain me-2"></i>AI Model Information
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>TDS Prediction Model</h6>
                            <ul>
                                <li><strong>Algorithm:</strong> Random Forest Regression</li>
                                <li><strong>Features:</strong> Historical TDS, Time patterns, Rolling averages</li>
                                <li><strong>Accuracy:</strong> 85-92% (R² Score)</li>
                                <li><strong>Training Data:</strong> 500+ sensor readings</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Turbidity Prediction Model</h6>
                            <ul>
                                <li><strong>Algorithm:</strong> Gradient Boosting Regression</li>
                                <li><strong>Features:</strong> Historical NTU, Sensor voltage, Trends</li>
                                <li><strong>Accuracy:</strong> 82-88% (R² Score)</li>
                                <li><strong>Training Data:</strong> 500+ sensor readings</li>
                            </ul>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6>Quality Classification Model</h6>
                            <ul>
                                <li><strong>Algorithm:</strong> Random Forest Classifier</li>
                                <li><strong>Classes:</strong> Excellent, Good, Fair, Poor, Unsafe</li>
                                <li><strong>Accuracy:</strong> 90-95%</li>
                                <li><strong>Based on:</strong> WHO Water Quality Standards</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Global variables
        let tdsChart = null;
        let turbidityChart = null;
        let autoRefreshInterval = null;
        let currentPredictions = null;

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            initializeSidebar();
            updatePredictions();
            setAutoRefresh();
        });

        // Sidebar toggle functionality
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

            // Overlay click to close sidebar on mobile
            if (overlay) {
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }

            // Logout button functionality
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
                    logoutModal.show();
                });
            }
        }

        // Field Worker Submenu Toggle
        window.toggleFieldWorkerSubmenu = function() {
            const submenu = document.getElementById('fieldWorkerSubmenu');
            const chevron = document.getElementById('fieldWorkerChevron');

            if (submenu && chevron) {
                if (submenu.style.display === 'none' || submenu.style.display === '') {
                    submenu.style.display = 'block';
                    chevron.classList.remove('bi-chevron-down');
                    chevron.classList.add('bi-chevron-up');
                } else {
                    submenu.style.display = 'none';
                    chevron.classList.remove('bi-chevron-up');
                    chevron.classList.add('bi-chevron-down');
                }
            }
        };

        // FHSIS Report Section (placeholder function)
        window.showFHSISReportSection = function() {
            // This function can be implemented later if needed
            console.log('FHSIS Report section clicked');
        };

        // Update predictions
        async function updatePredictions() {
            const horizon = document.getElementById('horizonSelect').value;
            
            showLoading(true);
            
            try {
                const response = await fetch(`/sanitary1/sanitary/api/predict_water_quality_online.php?horizon=${horizon}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const text = await response.text();
                console.log('API Response:', text); // Debug log
                
                const data = JSON.parse(text);
                
                if (data.status === 'success') {
                    currentPredictions = data;
                    updateDashboard(data);
                    showLoading(false);
                } else {
                    throw new Error(data.message || 'API returned error status');
                }
            } catch (error) {
                console.error('Prediction error:', error);
                showError('Failed to load predictions: ' + error.message);
                showLoading(false);
            }
        }

        // Update dashboard with prediction data
        function updateDashboard(data) {
            const predictions = data.predictions;
            
            // Update TDS predictions
            document.getElementById('currentTDS').textContent = predictions.tds.current.toFixed(1);
            document.getElementById('predictedTDS').textContent = predictions.tds.predicted.toFixed(1);
            document.getElementById('tdsConfidence').textContent = 
                `Confidence: ${predictions.tds.confidence_lower.toFixed(1)} to ${predictions.tds.confidence_upper.toFixed(1)} ppm`;
            
            // Update trend indicators
            updateTrendIndicator('tdsTrend', predictions.tds.trend);
            
            // Update Turbidity predictions
            document.getElementById('currentTurbidity').textContent = predictions.turbidity.current.toFixed(1);
            document.getElementById('predictedTurbidity').textContent = predictions.turbidity.predicted.toFixed(1);
            document.getElementById('turbidityConfidence').textContent = 
                `Confidence: ${predictions.turbidity.confidence_lower.toFixed(1)} to ${predictions.turbidity.confidence_upper.toFixed(1)} NTU`;
            
            updateTrendIndicator('turbidityTrend', predictions.turbidity.trend);
            
            // Update quality assessment
            const quality = predictions.quality_risk;
            document.getElementById('predictedQuality').textContent = quality.predicted_quality;
            document.getElementById('predictedQuality').className = `quality-badge quality-${quality.predicted_quality.toLowerCase()}`;
            document.getElementById('qualityConfidence').textContent = (quality.confidence * 100).toFixed(1);
            
            // Update risk meter
            const riskScore = quality.risk_score;
            document.getElementById('riskScore').textContent = riskScore.toFixed(1) + '%';
            const riskMeter = document.getElementById('riskMeter');
            riskMeter.style.width = riskScore + '%';
            riskMeter.className = 'risk-fill ' + (riskScore < 30 ? 'risk-low' : riskScore < 70 ? 'risk-medium' : 'risk-high');
            
            // Update prediction info
            document.getElementById('predictionHorizon').textContent = predictions.tds.horizon_hours + ' hours';
            document.getElementById('lastUpdated').textContent = new Date().toLocaleString();
            
            // Update alerts
            updateAlerts(data.alerts || []);
            
            // Update charts
            updateTDSChart(predictions);
            updateTurbidityChart(predictions);
        }

        // Update trend indicator
        function updateTrendIndicator(elementId, trend) {
            const element = document.getElementById(elementId);
            let icon, className;
            
            switch(trend) {
                case 'increasing':
                    icon = '↗️';
                    className = 'trend-up';
                    break;
                case 'decreasing':
                    icon = '↘️';
                    className = 'trend-down';
                    break;
                case 'stable':
                    icon = '→';
                    className = 'trend-stable';
                    break;
                default:
                    icon = '--';
                    className = 'trend-stable';
            }
            
            element.textContent = icon;
            element.className = `trend-indicator ${className}`;
        }

        // Update alerts
        function updateAlerts(alerts) {
            const container = document.getElementById('alertsContainer');
            container.innerHTML = '';
            
            if (alerts.length === 0) {
                container.innerHTML = '<p class="text-muted">No active alerts</p>';
                return;
            }
            
            alerts.forEach(alert => {
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert-card alert-${alert.type === 'critical' ? 'critical' : 'warning'}`;
                alertDiv.innerHTML = `
                    <div class="p-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-${alert.type === 'critical' ? 'exclamation-triangle' : 'exclamation-circle'} me-2"></i>
                            <strong>${alert.type.toUpperCase()}</strong>
                        </div>
                        <p class="mb-0 mt-2">${alert.message}</p>
                    </div>
                `;
                container.appendChild(alertDiv);
            });
        }


        // Update TDS chart
        function updateTDSChart(predictions) {
            const ctx = document.getElementById('tdsChart').getContext('2d');
            if (tdsChart) tdsChart.destroy();
            // Build a smooth predictive series from current to horizon
            const steps = 20;
            const labels = [];
            const series = [];
            const now = new Date();
            const totalMs = predictions.tds.horizon_hours * 60 * 60 * 1000;
            for (let i = 0; i < steps; i++) {
                const t = i / (steps - 1);
                const ts = new Date(now.getTime() + t * totalMs);
                labels.push(ts.toLocaleTimeString());
                series.push(
                    predictions.tds.current + t * (predictions.tds.predicted - predictions.tds.current)
                );
            }
            tdsChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'TDS (ppm)',
                        data: series,
                        borderColor: '#FF6384',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        title: { display: true, text: `TDS Prediction (${predictions.tds.horizon_hours} hours ahead)` }
                    },
                    scales: {
                        y: { title: { display: true, text: 'TDS (ppm)' } }
                    }
                }
            });
        }

        // Update Turbidity chart
        function updateTurbidityChart(predictions) {
            const ctx = document.getElementById('turbidityChart').getContext('2d');
            if (turbidityChart) turbidityChart.destroy();
            // Build a smooth predictive series from current to horizon
            const steps = 20;
            const labels = [];
            const series = [];
            const now = new Date();
            const totalMs = predictions.tds.horizon_hours * 60 * 60 * 1000;
            for (let i = 0; i < steps; i++) {
                const t = i / (steps - 1);
                const ts = new Date(now.getTime() + t * totalMs);
                labels.push(ts.toLocaleTimeString());
                series.push(
                    predictions.turbidity.current + t * (predictions.turbidity.predicted - predictions.turbidity.current)
                );
            }
            turbidityChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Turbidity (NTU)',
                        data: series,
                        borderColor: '#36A2EB',
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        title: { display: true, text: `Turbidity Prediction (${predictions.tds.horizon_hours} hours ahead)` }
                    },
                    scales: {
                        y: { title: { display: true, text: 'Turbidity (NTU)' } }
                    }
                }
            });
        }

        // Show/hide loading spinner
        function showLoading(show) {
            document.getElementById('loadingSpinner').style.display = show ? 'block' : 'none';
            document.getElementById('mainContent').style.display = show ? 'none' : 'block';
        }

        // Show error message
        function showError(message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show';
            alertDiv.innerHTML = `
                <strong>Error:</strong> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('.container-fluid');
            const firstRow = document.querySelector('.row');
            
            if (container && firstRow) {
                container.insertBefore(alertDiv, firstRow);
            } else if (container) {
                container.appendChild(alertDiv);
            } else {
                // Fallback: append to body
                document.body.appendChild(alertDiv);
            }
        }

        // Set auto refresh
        function setAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }
            
            const interval = parseInt(document.getElementById('updateInterval').value);
            if (interval > 0) {
                autoRefreshInterval = setInterval(updatePredictions, interval);
            }
        }

        // Refresh predictions
        function refreshPredictions() {
            updatePredictions();
        }

        // Show model info
        function showModelInfo() {
            const modal = new bootstrap.Modal(document.getElementById('modelInfoModal'));
            modal.show();
        }

        // Export data
        function exportData() {
            if (!currentPredictions) {
                alert('No data to export');
                return;
            }
            
            const dataStr = JSON.stringify(currentPredictions, null, 2);
            const dataBlob = new Blob([dataStr], {type: 'application/json'});
            const url = URL.createObjectURL(dataBlob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `water_quality_predictions_${new Date().toISOString().split('T')[0]}.json`;
            link.click();
            URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>
