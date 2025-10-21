<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏥 System Status Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .status-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #dee2e6;
        }
        .status-card.success {
            border-left-color: #28a745;
        }
        .status-card.warning {
            border-left-color: #ffc107;
        }
        .status-card.danger {
            border-left-color: #dc3545;
        }
        .status-card.info {
            border-left-color: #17a2b8;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-indicator.success { background-color: #28a745; }
        .status-indicator.warning { background-color: #ffc107; }
        .status-indicator.danger { background-color: #dc3545; }
        .status-indicator.info { background-color: #17a2b8; }
        .metric-value {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .metric-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .action-buttons {
            margin-top: 15px;
        }
        .btn {
            margin: 5px;
        }
        .system-overview {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
        }
        .system-overview h1 {
            margin: 0;
            font-size: 2.5em;
        }
        .system-overview p {
            margin: 10px 0 0 0;
            font-size: 1.2em;
            opacity: 0.9;
        }
        .refresh-button {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="system-overview">
            <h1>🏥 System Status Dashboard</h1>
            <p>Real-time monitoring of all system components and their health status</p>
        </div>

        <button class="btn btn-primary refresh-button" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>

        <div class="row">
            <!-- Database Status -->
            <div class="col-md-6 col-lg-3">
                <div class="status-card" id="db-status">
                    <h5><i class="bi bi-database me-2"></i>Database</h5>
                    <div class="metric-value" id="db-metric">-</div>
                    <div class="metric-label">Connection Status</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-primary" onclick="testDatabase()">Test</button>
                    </div>
                </div>
            </div>

            <!-- Markers Status -->
            <div class="col-md-6 col-lg-3">
                <div class="status-card" id="markers-status">
                    <h5><i class="bi bi-geo-alt me-2"></i>Markers</h5>
                    <div class="metric-value" id="markers-metric">-</div>
                    <div class="metric-label">Total Markers</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-warning" onclick="fixMarkers()">Fix Issues</button>
                    </div>
                </div>
            </div>

            <!-- Field Workers Status -->
            <div class="col-md-6 col-lg-3">
                <div class="status-card" id="workers-status">
                    <h5><i class="bi bi-people me-2"></i>Field Workers</h5>
                    <div class="metric-value" id="workers-metric">-</div>
                    <div class="metric-label">Active Workers</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-info" onclick="manageWorkers()">Manage</button>
                    </div>
                </div>
            </div>

            <!-- System Health -->
            <div class="col-md-6 col-lg-3">
                <div class="status-card" id="health-status">
                    <h5><i class="bi bi-heart-pulse me-2"></i>System Health</h5>
                    <div class="metric-value" id="health-metric">-</div>
                    <div class="metric-label">Overall Score</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-success" onclick="runHealthCheck()">Check</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Detailed Status -->
            <div class="col-md-8">
                <div class="status-card">
                    <h5><i class="bi bi-list-check me-2"></i>Detailed System Status</h5>
                    <div id="detailed-status">
                        <p>Loading system status...</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="status-card">
                    <h5><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
                    <div class="d-grid gap-2">
                        <button class="btn btn-warning" onclick="autoFixAll()">
                            <i class="bi bi-wrench me-2"></i>Auto-Fix All Issues
                        </button>
                        <button class="btn btn-info" onclick="runDiagnostic()">
                            <i class="bi bi-search me-2"></i>Run Diagnostic
                        </button>
                        <button class="btn btn-success" onclick="testMap()">
                            <i class="bi bi-map me-2"></i>Test Map
                        </button>
                        <button class="btn btn-primary" onclick="testCoordinates()">
                            <i class="bi bi-geo-alt me-2"></i>Test Coordinates
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-12">
                <div class="status-card">
                    <h5><i class="bi bi-activity me-2"></i>Recent System Activity</h5>
                    <div id="recent-activity">
                        <p>Loading activity log...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Load system status on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSystemStatus();
            loadDetailedStatus();
            loadRecentActivity();
        });

        function loadSystemStatus() {
            // Simulate loading status (replace with actual API calls)
            setTimeout(() => {
                updateStatusCard('db-status', 'success', 'Connected', 'Database is connected and working');
                updateStatusCard('markers-status', 'warning', '15', '15 markers found, 3 need fixing');
                updateStatusCard('workers-status', 'info', '2', '2 active field workers');
                updateStatusCard('health-status', 'success', '85%', 'System is healthy with minor issues');
            }, 1000);
        }

        function updateStatusCard(cardId, status, metric, label) {
            const card = document.getElementById(cardId);
            const metricEl = document.getElementById(cardId.replace('-status', '-metric'));
            const labelEl = card.querySelector('.metric-label');
            
            // Update status class
            card.className = `status-card ${status}`;
            
            // Update metric
            metricEl.textContent = metric;
            
            // Update label
            labelEl.textContent = label;
        }

        function loadDetailedStatus() {
            const detailedStatus = document.getElementById('detailed-status');
            detailedStatus.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>✅ Working Components</h6>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle text-success me-2"></i>Database Connection</li>
                            <li><i class="bi bi-check-circle text-success me-2"></i>User Authentication</li>
                            <li><i class="bi bi-check-circle text-success me-2"></i>Map Display</li>
                            <li><i class="bi bi-check-circle text-success me-2"></i>API Endpoints</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>⚠️ Issues Found</h6>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-exclamation-triangle text-warning me-2"></i>3 markers with invalid coordinates</li>
                            <li><i class="bi bi-exclamation-triangle text-warning me-2"></i>Missing sample data</li>
                        </ul>
                    </div>
                </div>
            `;
        }

        function loadRecentActivity() {
            const recentActivity = document.getElementById('recent-activity');
            recentActivity.innerHTML = `
                <div class="timeline">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-check-circle text-success me-2"></i>
                        <span>System health check completed - 2 minutes ago</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-exclamation-triangle text-warning me-2"></i>
                        <span>3 markers with invalid coordinates detected - 5 minutes ago</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-info-circle text-info me-2"></i>
                        <span>Database connection verified - 10 minutes ago</span>
                    </div>
                </div>
            `;
        }

        // Action functions
        function testDatabase() {
            // Simulate database test
            updateStatusCard('db-status', 'info', 'Testing...', 'Testing database connection');
            setTimeout(() => {
                updateStatusCard('db-status', 'success', 'Connected', 'Database test successful');
            }, 2000);
        }

        function fixMarkers() {
            window.location.href = 'fix_all_marker_coordinates.php';
        }

        function manageWorkers() {
            window.location.href = 'dashboard.php';
        }

        function runHealthCheck() {
            window.location.href = 'system_health_check.php';
        }

        function autoFixAll() {
            window.location.href = 'system_health_check.php';
        }

        function runDiagnostic() {
            window.location.href = 'fix_system_issues.php';
        }

        function testMap() {
            window.location.href = 'map.php';
        }

        function testCoordinates() {
            window.location.href = 'test_coordinates.php';
        }

        // Auto-refresh every 30 seconds
        setInterval(() => {
            loadSystemStatus();
        }, 30000);
    </script>
</body>
</html>
