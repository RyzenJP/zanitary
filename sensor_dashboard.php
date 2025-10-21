<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

include 'db.php';

// Get sensor data summary
$sensor_summary = [];
try {
    $summary_sql = "SELECT 
        (SELECT COUNT(*) FROM tds_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as tds_readings_24h,
        (SELECT COUNT(*) FROM turbidity_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as turbidity_readings_24h,
        (SELECT COUNT(*) FROM sensor_devices WHERE status = 'active') as active_devices,
        (SELECT COUNT(*) FROM sensor_alerts WHERE is_resolved = FALSE) as active_alerts,
        (SELECT AVG(tds_value) FROM tds_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as avg_tds_1h,
        (SELECT AVG(ntu_value) FROM turbidity_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as avg_turbidity_1h";
    
    $result = $conn->query($summary_sql);
    if ($result) {
        $sensor_summary = $result->fetch_assoc();
    }
} catch (Exception $e) {
    error_log("Error fetching sensor summary: " . $e->getMessage());
}

// Get recent sensor readings
$recent_readings = [];
try {
    $readings_sql = "SELECT 
        'tds' as sensor_type,
        t.tds_value as value,
        t.voltage,
        t.reading_time,
        t.device_id,
        t.location_id,
        m.address as location_name
    FROM tds_readings t
    LEFT JOIN markers m ON t.location_id = m.id
    WHERE t.reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    UNION ALL
    SELECT 
        'turbidity' as sensor_type,
        t.ntu_value as value,
        t.voltage,
        t.reading_time,
        t.device_id,
        t.location_id,
        m.address as location_name
    FROM turbidity_readings t
    LEFT JOIN markers m ON t.location_id = m.id
    WHERE t.reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ORDER BY reading_time DESC
    LIMIT 20";
    
    $result = $conn->query($readings_sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_readings[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching recent readings: " . $e->getMessage());
}

// Get active alerts
$active_alerts = [];
try {
    $alerts_sql = "SELECT 
        a.id,
        a.device_id,
        a.alert_type,
        a.alert_level,
        a.message,
        a.sensor_value,
        a.created_at,
        a.location_id,
        m.address as location_name
    FROM sensor_alerts a
    LEFT JOIN markers m ON a.location_id = m.id
    WHERE a.is_resolved = FALSE
    ORDER BY a.created_at DESC
    LIMIT 10";
    
    $result = $conn->query($alerts_sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $active_alerts[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching alerts: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sensor Dashboard - Sanitary System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sensor-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .sensor-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .sensor-unit {
            font-size: 1.2rem;
            opacity: 0.8;
        }
        
        .alert-card {
            border-left: 4px solid #dc3545;
            background: #fff5f5;
        }
        
        .alert-warning {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        
        .alert-info {
            border-left-color: #17a2b8;
            background: #f0f9ff;
        }
        
        .reading-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.3s;
        }
        
        .reading-item:hover {
            background-color: #f8f9fa;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .status-active { background-color: #28a745; }
        .status-inactive { background-color: #dc3545; }
        .status-maintenance { background-color: #ffc107; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="bi bi-activity"></i> Water Quality Sensor Dashboard</h2>
                <p class="text-muted">Real-time monitoring of water quality sensors</p>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="sensor-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">TDS Readings (24h)</h6>
                            <div class="sensor-value"><?= $sensor_summary['tds_readings_24h'] ?? 0 ?></div>
                        </div>
                        <i class="bi bi-droplet-fill" style="font-size: 2rem; opacity: 0.7;"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="sensor-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Turbidity Readings (24h)</h6>
                            <div class="sensor-value"><?= $sensor_summary['turbidity_readings_24h'] ?? 0 ?></div>
                        </div>
                        <i class="bi bi-eye-fill" style="font-size: 2rem; opacity: 0.7;"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="sensor-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Active Devices</h6>
                            <div class="sensor-value"><?= $sensor_summary['active_devices'] ?? 0 ?></div>
                        </div>
                        <i class="bi bi-cpu-fill" style="font-size: 2rem; opacity: 0.7;"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="sensor-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Active Alerts</h6>
                            <div class="sensor-value"><?= $sensor_summary['active_alerts'] ?? 0 ?></div>
                        </div>
                        <i class="bi bi-exclamation-triangle-fill" style="font-size: 2rem; opacity: 0.7;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Current Values -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-droplet"></i> Current TDS Level</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="sensor-value text-primary">
                            <?= number_format($sensor_summary['avg_tds_1h'] ?? 0, 2) ?>
                            <span class="sensor-unit">ppm</span>
                        </div>
                        <p class="text-muted">Average over last hour</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-eye"></i> Current Turbidity Level</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="sensor-value text-info">
                            <?= number_format($sensor_summary['avg_turbidity_1h'] ?? 0, 2) ?>
                            <span class="sensor-unit">NTU</span>
                        </div>
                        <p class="text-muted">Average over last hour</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Data -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-graph-up"></i> Recent Sensor Readings</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="sensorChart" width="400" height="200"></canvas>
                    </div>
                </div>
                
                <!-- Water Quality Predictions -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-crystal-ball"></i> Water Quality Predictions</h5>
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-primary" onclick="loadPredictions(6)">6 Hours</button>
                            <button class="btn btn-sm btn-outline-primary" onclick="loadPredictions(12)">12 Hours</button>
                            <button class="btn btn-sm btn-outline-primary" onclick="loadPredictions(24)">24 Hours</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="predictionsContent">
                            <div class="text-center py-4">
                                <i class="bi bi-hourglass-split display-4 text-muted d-block mb-2"></i>
                                <p class="text-muted">Click a time period to load predictions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-list-ul"></i> Recent Readings</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($recent_readings)): ?>
                            <?php foreach (array_slice($recent_readings, 0, 10) as $reading): ?>
                                <div class="reading-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= ucfirst($reading['sensor_type']) ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <?= $reading['location_name'] ?: 'Unknown Location' ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold">
                                                <?= number_format($reading['value'], 2) ?>
                                                <?= $reading['sensor_type'] === 'tds' ? 'ppm' : 'NTU' ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= date('H:i', strtotime($reading['reading_time'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No recent readings
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if (!empty($active_alerts)): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-exclamation-triangle"></i> Active Alerts</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($active_alerts as $alert): ?>
                            <div class="alert alert-<?= $alert['alert_level'] === 'critical' ? 'danger' : ($alert['alert_level'] === 'warning' ? 'warning' : 'info') ?> alert-dismissible fade show">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong><?= ucfirst(str_replace('_', ' ', $alert['alert_type'])) ?></strong>
                                        <br>
                                        <?= htmlspecialchars($alert['message']) ?>
                                        <br>
                                        <small class="text-muted">
                                            Device: <?= htmlspecialchars($alert['device_id']) ?> | 
                                            Location: <?= htmlspecialchars($alert['location_name'] ?: 'Unknown') ?> | 
                                            <?= date('M j, Y H:i', strtotime($alert['created_at'])) ?>
                                        </small>
                                    </div>
                                    <button type="button" class="btn-close" onclick="resolveAlert(<?= $alert['id'] ?>)"></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize sensor chart
        const ctx = document.getElementById('sensorChart').getContext('2d');
        const sensorChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'TDS (ppm)',
                    data: [],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }, {
                    label: 'Turbidity (NTU)',
                    data: [],
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1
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

        // Load sensor data
        function loadSensorData() {
            fetch('api/get_sensor_data.php?type=all&hours=24&limit=50')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateChart(data.data);
                    }
                })
                .catch(error => {
                    console.error('Error loading sensor data:', error);
                });
        }

        // Update chart with new data
        function updateChart(data) {
            const tdsData = data.tds || [];
            const turbidityData = data.turbidity || [];
            
            // Combine and sort by time
            const allData = [...tdsData, ...turbidityData]
                .sort((a, b) => new Date(a.reading_time) - new Date(b.reading_time));
            
            const labels = allData.map(item => 
                new Date(item.reading_time).toLocaleTimeString()
            );
            
            const tdsValues = allData
                .filter(item => item.sensor_type === 'tds')
                .map(item => item.value);
            
            const turbidityValues = allData
                .filter(item => item.sensor_type === 'turbidity')
                .map(item => item.value);
            
            sensorChart.data.labels = labels;
            sensorChart.data.datasets[0].data = tdsValues;
            sensorChart.data.datasets[1].data = turbidityValues;
            sensorChart.update();
        }

        // Resolve alert
        function resolveAlert(alertId) {
            fetch('api/resolve_alert.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ alert_id: alertId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error resolving alert: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error resolving alert:', error);
                alert('Error resolving alert');
            });
        }

        // Load predictions
        function loadPredictions(hours) {
            const content = document.getElementById('predictionsContent');
            content.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading predictions for ${hours} hours...</p>
                </div>
            `;
            
            fetch(`api/get_water_quality_predictions.php?horizon=${hours}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayPredictions(data.data, data.current_values);
                    } else {
                        content.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                ${data.message}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading predictions:', error);
                    content.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle me-2"></i>
                            Error loading predictions
                        </div>
                    `;
                });
        }

        function displayPredictions(predictionData, currentValues) {
            const content = document.getElementById('predictionsContent');
            
            let html = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="card-title">Current TDS</h6>
                                <h4 class="text-primary">${currentValues.tds.toFixed(2)} ppm</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <h6 class="card-title">Current Turbidity</h6>
                                <h4 class="text-info">${currentValues.turbidity.toFixed(2)} NTU</h4>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h6>Predicted Values (${predictionData.horizon_hours} hours ahead)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>TDS (ppm)</th>
                                <th>Turbidity (NTU)</th>
                                <th>Quality</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            predictionData.predictions.forEach(prediction => {
                const qualityClass = prediction.water_quality === 'good' ? 'success' : 
                                   prediction.water_quality === 'warning' ? 'warning' : 'danger';
                const qualityIcon = prediction.water_quality === 'good' ? 'check-circle' : 
                                  prediction.water_quality === 'warning' ? 'exclamation-triangle' : 'x-circle';
                
                html += `
                    <tr>
                        <td>${new Date(prediction.timestamp).toLocaleString()}</td>
                        <td>${prediction.tds}</td>
                        <td>${prediction.turbidity}</td>
                        <td>
                            <span class="badge bg-${qualityClass}">
                                <i class="bi bi-${qualityIcon} me-1"></i>
                                ${prediction.water_quality.toUpperCase()}
                            </span>
                        </td>
                    </tr>
                `;
            });
            
            html += `
                        </tbody>
                    </table>
                </div>
                <div class="text-muted small">
                    <i class="bi bi-info-circle me-1"></i>
                    Generated at: ${new Date(predictionData.generated_at).toLocaleString()}
                </div>
            `;
            
            content.innerHTML = html;
        }

        // Load data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSensorData();
            
            // Refresh data every 30 seconds
            setInterval(loadSensorData, 30000);
        });
    </script>
</body>
</html>
