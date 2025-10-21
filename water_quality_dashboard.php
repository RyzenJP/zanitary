<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Check if user is authenticated and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Fetch water sources and their latest sensor data
$waterSources = [];
$query = "SELECT l.*, 
          COALESCE(sd.tds_level, 0) as latest_tds,
          COALESCE(sd.turbidity, 0) as latest_turbidity,
          COALESCE(sd.temperature, 0) as latest_temperature,
          COALESCE(sd.ph_level, 7.0) as latest_ph,
          COALESCE(sd.recorded_datetime, 'No data') as last_reading
          FROM location l
          LEFT JOIN (
              SELECT location_id, tds_level, turbidity, temperature, ph_level, recorded_datetime
              FROM sensor_data sd1
              WHERE recorded_datetime = (
                  SELECT MAX(recorded_datetime)
                  FROM sensor_data sd2
                  WHERE sd2.location_id = sd1.location_id
              )
          ) sd ON l.location_id = sd.location_id
          ORDER BY l.location_name";

$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $waterSources[] = $row;
    }
}

// Function to get water quality status
function getWaterQualityStatus($tds, $turbidity) {
    if ($tds > 1200 || $turbidity > 25) {
        return ['status' => 'unsafe', 'color' => 'red', 'icon' => '🔴'];
    } elseif ($tds > 900 || $turbidity > 10) {
        return ['status' => 'warning', 'color' => 'yellow', 'icon' => '🟡'];
    } elseif ($tds > 600 || $turbidity > 5) {
        return ['status' => 'fair', 'color' => 'orange', 'icon' => '🟠'];
    } elseif ($tds > 300 || $turbidity > 1) {
        return ['status' => 'good', 'color' => 'blue', 'icon' => '🔵'];
    } else {
        return ['status' => 'excellent', 'color' => 'green', 'icon' => '🟢'];
    }
}

// Get statistics
$totalSources = count($waterSources);
$excellentCount = 0;
$goodCount = 0;
$fairCount = 0;
$warningCount = 0;
$unsafeCount = 0;

foreach ($waterSources as $source) {
    $status = getWaterQualityStatus($source['latest_tds'], $source['latest_turbidity']);
    switch ($status['status']) {
        case 'excellent': $excellentCount++; break;
        case 'good': $goodCount++; break;
        case 'fair': $fairCount++; break;
        case 'warning': $warningCount++; break;
        case 'unsafe': $unsafeCount++; break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Monitoring Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .status-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .status-card:hover {
            transform: translateY(-2px);
        }
        .status-excellent { border-left-color: #28a745; }
        .status-good { border-left-color: #007bff; }
        .status-fair { border-left-color: #fd7e14; }
        .status-warning { border-left-color: #ffc107; }
        .status-unsafe { border-left-color: #dc3545; }
        
        .alert-flash {
            animation: flash 2s infinite;
        }
        @keyframes flash {
            0%, 50% { opacity: 1; }
            25%, 75% { opacity: 0.5; }
        }
        
        .sensor-value {
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .quality-indicator {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .real-time-update {
            background: linear-gradient(45deg, #f0f8ff, #e6f3ff);
            border: 1px solid #b3d9ff;
        }
    </style>
</head>
<body>
    <?php include 'partials/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'partials/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-droplet-fill text-primary"></i>
                        Water Quality Monitoring Dashboard
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshData()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openMapView()">
                                <i class="bi bi-map"></i> Map View
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Alert Banner for Unsafe Water -->
                <?php if ($unsafeCount > 0): ?>
                <div class="alert alert-danger alert-flash" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <strong>URGENT:</strong> <?php echo $unsafeCount; ?> water source(s) have unsafe quality levels requiring immediate attention!
                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="viewUnsafeSources()">
                        View Details
                    </button>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card status-card status-excellent h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-success">🟢 Excellent</h5>
                                <h2 class="text-success"><?php echo $excellentCount; ?></h2>
                                <small class="text-muted">of <?php echo $totalSources; ?> sources</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card status-card status-good h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-primary">🔵 Good</h5>
                                <h2 class="text-primary"><?php echo $goodCount; ?></h2>
                                <small class="text-muted">of <?php echo $totalSources; ?> sources</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card status-card status-fair h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-warning">🟠 Fair</h5>
                                <h2 class="text-warning"><?php echo $fairCount; ?></h2>
                                <small class="text-muted">of <?php echo $totalSources; ?> sources</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card status-card status-warning h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-warning">🟡 Warning</h5>
                                <h2 class="text-warning"><?php echo $warningCount; ?></h2>
                                <small class="text-muted">of <?php echo $totalSources; ?> sources</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card status-card status-unsafe h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title text-danger">🔴 Unsafe</h5>
                                <h2 class="text-danger"><?php echo $unsafeCount; ?></h2>
                                <small class="text-muted">of <?php echo $totalSources; ?> sources</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="card bg-light h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title">📊 Total</h5>
                                <h2 class="text-dark"><?php echo $totalSources; ?></h2>
                                <small class="text-muted">water sources</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Water Quality Distribution</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="qualityChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Average TDS Levels</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="tdsChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Water Sources Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul"></i> 
                            Water Sources & Real-Time Sensor Data
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>TDS (mg/L)</th>
                                        <th>Turbidity (NTU)</th>
                                        <th>Temperature (°C)</th>
                                        <th>pH Level</th>
                                        <th>Last Reading</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($waterSources as $source): ?>
                                    <?php $status = getWaterQualityStatus($source['latest_tds'], $source['latest_turbidity']); ?>
                                    <tr class="<?php echo $status['status'] === 'unsafe' ? 'table-danger' : ''; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($source['location_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($source['address'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $status['color']; ?>">
                                                <?php echo $status['icon']; ?> <?php echo ucfirst($status['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sensor-value text-<?php echo $source['latest_tds'] > 1200 ? 'danger' : ($source['latest_tds'] > 900 ? 'warning' : 'success'); ?>">
                                                <?php echo number_format($source['latest_tds'], 1); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sensor-value text-<?php echo $source['latest_turbidity'] > 25 ? 'danger' : ($source['latest_turbidity'] > 10 ? 'warning' : 'success'); ?>">
                                                <?php echo number_format($source['latest_turbidity'], 1); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sensor-value">
                                                <?php echo number_format($source['latest_temperature'], 1); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sensor-value text-<?php echo $source['latest_ph'] < 6.5 || $source['latest_ph'] > 8.5 ? 'warning' : 'success'; ?>">
                                                <?php echo number_format($source['latest_ph'], 1); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo $source['last_reading'] === 'No data' ? 'No data' : date('M j, Y H:i', strtotime($source['last_reading'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="viewDetails(<?php echo $source['location_id']; ?>)">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-success" onclick="viewHistory(<?php echo $source['location_id']; ?>)">
                                                    <i class="bi bi-graph-up"></i>
                                                </button>
                                                <?php if ($status['status'] === 'unsafe'): ?>
                                                <button class="btn btn-outline-danger" onclick="createTask(<?php echo $source['location_id']; ?>)">
                                                    <i class="bi bi-exclamation-triangle"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modals -->
    <!-- Sensor Details Modal -->
    <div class="modal fade" id="sensorDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sensor Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="sensorDetailsContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Historical Data Modal -->
    <div class="modal fade" id="historicalDataModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historical Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <canvas id="historicalChart" width="800" height="400"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize charts
        const qualityCtx = document.getElementById('qualityChart').getContext('2d');
        const qualityChart = new Chart(qualityCtx, {
            type: 'doughnut',
            data: {
                labels: ['Excellent', 'Good', 'Fair', 'Warning', 'Unsafe'],
                datasets: [{
                    data: [<?php echo $excellentCount; ?>, <?php echo $goodCount; ?>, <?php echo $fairCount; ?>, <?php echo $warningCount; ?>, <?php echo $unsafeCount; ?>],
                    backgroundColor: ['#28a745', '#007bff', '#fd7e14', '#ffc107', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // TDS Chart (placeholder - you can add real data)
        const tdsCtx = document.getElementById('tdsChart').getContext('2d');
        const tdsChart = new Chart(tdsCtx, {
            type: 'bar',
            data: {
                labels: ['Excellent', 'Good', 'Fair', 'Warning', 'Unsafe'],
                datasets: [{
                    label: 'Average TDS (mg/L)',
                    data: [150, 450, 750, 1050, 1400],
                    backgroundColor: ['#28a745', '#007bff', '#fd7e14', '#ffc107', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Functions
        function refreshData() {
            location.reload();
        }

        function openMapView() {
            window.open('map.php?view=water_quality', '_blank');
        }

        function viewUnsafeSources() {
            // Filter table to show only unsafe sources
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                if (row.classList.contains('table-danger')) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function viewDetails(locationId) {
            fetch(`sensor_data_manager.php?action=get_latest_readings&location_id=${locationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const sensor = data.data;
                        document.getElementById('sensorDetailsContent').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Latest Readings</h6>
                                    <p><strong>TDS:</strong> ${sensor.tds_level} mg/L</p>
                                    <p><strong>Turbidity:</strong> ${sensor.turbidity} NTU</p>
                                    <p><strong>Temperature:</strong> ${sensor.temperature}°C</p>
                                    <p><strong>pH:</strong> ${sensor.ph_level}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-${sensor.water_quality.color}">${sensor.water_quality.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Quality Assessment</h6>
                                    <p><strong>TDS Level:</strong> ${sensor.tds_level > 1200 ? 'Unsafe' : (sensor.tds_level > 900 ? 'Warning' : 'Acceptable')}</p>
                                    <p><strong>Turbidity Level:</strong> ${sensor.turbidity > 25 ? 'Unsafe' : (sensor.turbidity > 10 ? 'Warning' : 'Acceptable')}</p>
                                    <p><strong>Last Updated:</strong> ${new Date(sensor.recorded_datetime).toLocaleString()}</p>
                                </div>
                            </div>
                        `;
                        new bootstrap.Modal(document.getElementById('sensorDetailsModal')).show();
                    }
                });
        }

        function viewHistory(locationId) {
            fetch(`sensor_data_manager.php?action=get_historical_data&location_id=${locationId}&days=7`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const historicalData = data.data;
                        const labels = historicalData.map(item => new Date(item.recorded_datetime).toLocaleDateString());
                        const tdsData = historicalData.map(item => item.tds_level);
                        const turbidityData = historicalData.map(item => item.turbidity);

                        const historicalCtx = document.getElementById('historicalChart').getContext('2d');
                        new Chart(historicalCtx, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'TDS (mg/L)',
                                    data: tdsData,
                                    borderColor: '#007bff',
                                    backgroundColor: 'rgba(0, 123, 255, 0.1)'
                                }, {
                                    label: 'Turbidity (NTU)',
                                    data: turbidityData,
                                    borderColor: '#28a745',
                                    backgroundColor: 'rgba(40, 167, 69, 0.1)'
                                }]
                            },
                            options: {
                                responsive: true,
                                scales: {
                                    y: {
                                        beginAtZero: true
                                    }
                                }
                            }
                        });
                        new bootstrap.Modal(document.getElementById('historicalDataModal')).show();
                    }
                });
        }

        function createTask(locationId) {
            // Redirect to dashboard to create a sanitation task
            window.open(`dashboard.php?create_task=1&location_id=${locationId}&task_type=water_sanitation`, '_blank');
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshData, 30000);
    </script>
</body>
</html>
