<?php
require_once '../includes/auth_middleware.php';

// Initialize dashboard protection for device monitoring
initDashboardProtection();

// Database configuration
$servername = "localhost";
$username = "u520834156_userBCWaters25";
$password = "^u4ctM3J8!w";
$dbname = "u520834156_DBBagoWaters25";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get latest readings
$result = $conn->query("SELECT * FROM tds_readings ORDER BY reading_time DESC LIMIT 100");
$readings = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $readings[] = $row;
    }
}

// Get stats for the gauge
$stats = $conn->query("SELECT 
    AVG(tds_value) as avg_tds,
    MAX(tds_value) as max_tds,
    MIN(tds_value) as min_tds,
    COUNT(*) as total_readings
    FROM tds_readings")->fetch_assoc();

$conn->close();

// Function to classify TDS value
function classifyTds($value) {
    if ($value <= 50) return ['level' => 'Low', 'class' => 'success'];
    if ($value <= 150) return ['level' => 'Drinkable', 'class' => 'primary'];
    if ($value <= 300) return ['level' => 'Acceptable', 'class' => 'info'];
    if ($value <= 500) return ['level' => 'Borderline', 'class' => 'warning'];
    return ['level' => 'Dangerous', 'class' => 'danger'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TDS Monitoring Dashboard</title>
    <?= getCacheControlMetaTags() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <style>
        .gauge-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .table-container {
            max-height: 500px;
            overflow-y: auto;
        }
        .refresh-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        .last-updated {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .tds-level {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.85rem;
        }
        .bg-success { background-color: #28a745; color: white; }
        .bg-primary { background-color: #007bff; color: white; }
        .bg-info { background-color: #17a2b8; color: white; }
        .bg-warning { background-color: #ffc107; color: black; }
        .bg-danger { background-color: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <h1 class="text-center mb-4">Water Quality Monitoring Dashboard</h1>
        
        <div class="refresh-controls justify-content-end d-flex">
            <div class="last-updated">Last updated: <span id="lastUpdated"><?php echo date('Y-m-d H:i:s'); ?></span></div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="autoRefreshToggle" checked>
                <label class="form-check-label" for="autoRefreshToggle">Auto Refresh</label>
            </div>
            <select class="form-select form-select-sm" id="refreshInterval" style="width: 120px;">
                <option value="5000">5 seconds</option>
                <option value="10000" selected>10 seconds</option>
                <option value="30000">30 seconds</option>
                <option value="60000">1 minute</option>
            </select>
            <button class="btn btn-sm btn-primary" id="manualRefresh">Refresh Now</button>
        </div>
        
        <div class="row">
            <!-- Gauge and Stats -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Current TDS Level</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="gauge-container">
                            <canvas id="tdsGauge"></canvas>
                        </div>
                        <h2 class="mt-3" id="currentTds"><?php echo round($readings[0]['tds_value'] ?? 0); ?> ppm</h2>
                        <p class="text-muted">Last reading: <span id="lastReadingTime"><?php echo $readings[0]['reading_time'] ?? 'N/A'; ?></span></p>
                        <?php if (!empty($readings)): ?>
                        <div class="mt-2">
                            <?php $classification = classifyTds($readings[0]['tds_value']); ?>
                            <span class="tds-level bg-<?php echo $classification['class']; ?>">
                                <?php echo $classification['level']; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">Statistics</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Average TDS
                                <span class="badge bg-primary rounded-pill" id="avgTds"><?php echo round($stats['avg_tds']); ?> ppm</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Maximum TDS
                                <span class="badge bg-danger rounded-pill" id="maxTds"><?php echo round($stats['max_tds']); ?> ppm</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Minimum TDS
                                <span class="badge bg-success rounded-pill" id="minTds"><?php echo round($stats['min_tds']); ?> ppm</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Total Readings
                                <span class="badge bg-secondary rounded-pill" id="totalReadings"><?php echo $stats['total_readings']; ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Chart -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">TDS Level History</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="tdsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="card-title mb-0">Recent Readings</h5>
                    </div>
                    <div class="card-body table-container">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>TDS (ppm)</th>
                                    <th>Level</th>
                                    <th>Analog Value</th>
                                    <th>Voltage</th>
                                    <th>Temperature</th>
                                </tr>
                            </thead>
                            <tbody id="readingsTableBody">
                                <?php foreach($readings as $reading): 
                                    $classification = classifyTds($reading['tds_value']);
                                ?>
                                <tr>
                                    <td><?php echo $reading['reading_time']; ?></td>
                                    <td><?php echo $reading['tds_value']; ?></td>
                                    <td><span class="tds-level bg-<?php echo $classification['class']; ?>"><?php echo $classification['level']; ?></span></td>
                                    <td><?php echo $reading['analog_value']; ?></td>
                                    <td><?php echo number_format($reading['voltage'], 2); ?></td>
                                    <td><?php echo $reading['temperature'] !== null ? number_format($reading['temperature'], 1) . '°C' : 'N/A'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize variables
        let tdsGauge, tdsChart;
        let refreshIntervalId;
        const refreshInterval = document.getElementById('refreshInterval');
        const autoRefreshToggle = document.getElementById('autoRefreshToggle');
        const manualRefresh = document.getElementById('manualRefresh');
        
        // Function to classify TDS value
        function classifyTds(value) {
            if (value <= 50) return { level: 'Low', class: 'success' };
            if (value <= 150) return { level: 'Drinkable', class: 'primary' };
            if (value <= 300) return { level: 'Acceptable', class: 'info' };
            if (value <= 500) return { level: 'Borderline', class: 'warning' };
            return { level: 'Dangerous', class: 'danger' };
        }
        
        // Initialize charts
        function initializeCharts() {
            // Gauge Chart
            const gaugeCtx = document.getElementById('tdsGauge').getContext('2d');
            tdsGauge = new Chart(gaugeCtx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [<?php echo $readings[0]['tds_value'] ?? 0; ?>, 1000 - (<?php echo $readings[0]['tds_value'] ?? 0; ?> || 0)],
                        backgroundColor: [
                            getColor(<?php echo $readings[0]['tds_value'] ?? 0; ?>),
                            '#f5f5f5'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    circumference: Math.PI,
                    rotation: Math.PI,
                    cutout: '80%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                }
            });

            // Line Chart
            const chartCtx = document.getElementById('tdsChart').getContext('2d');
            tdsChart = new Chart(chartCtx, {
                type: 'line',
                data: {
                    labels: [<?php echo implode(',', array_map(function($r) { return "'" . substr($r['reading_time'], 11, 5) . "'"; }, array_reverse($readings))); ?>],
                    datasets: [{
                        label: 'TDS (ppm)',
                        data: [<?php echo implode(',', array_map(function($r) { return $r['tds_value']; }, array_reverse($readings))); ?>],
                        borderColor: '#4e73df',
                        backgroundColor: 'rgba(78, 115, 223, 0.05)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: false
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                afterBody: function(context) {
                                    const value = context[0].raw;
                                    const classification = classifyTds(value);
                                    return `Level: ${classification.level}`;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Helper function to determine gauge color based on TDS value
        function getColor(tds) {
            if (tds <= 50) return '#28a745'; // Low (green)
            if (tds <= 150) return '#007bff'; // Drinkable (blue)
            if (tds <= 300) return '#17a2b8'; // Acceptable (cyan)
            if (tds <= 500) return '#ffc107'; // Borderline (yellow)
            return '#dc3545'; // Dangerous (red)
        }
        
        // Fetch new data from server
        function fetchData() {
            axios.get('get_latest_data.php')
                .then(response => {
                    const data = response.data;
                    
                    // Update last updated time
                    document.getElementById('lastUpdated').textContent = new Date().toLocaleString();
                    
                    // Update current reading display
                    if (data.readings.length > 0) {
                        const latest = data.readings[0];
                        document.getElementById('currentTds').textContent = Math.round(latest.tds_value) + ' ppm';
                        document.getElementById('lastReadingTime').textContent = latest.reading_time;
                        
                        // Update classification
                        const classification = classifyTds(latest.tds_value);
                        const levelElement = document.querySelector('.card-body.text-center .tds-level');
                        if (levelElement) {
                            levelElement.className = 'tds-level bg-' + classification.class;
                            levelElement.textContent = classification.level;
                        }
                        
                        // Update gauge
                        tdsGauge.data.datasets[0].data = [latest.tds_value, 1000 - latest.tds_value];
                        tdsGauge.data.datasets[0].backgroundColor = [getColor(latest.tds_value), '#f5f5f5'];
                        tdsGauge.update();
                    }
                    
                    // Update chart
                    const labels = data.readings.map(r => r.reading_time.substring(11, 16)).reverse();
                    const values = data.readings.map(r => r.tds_value).reverse();
                    
                    tdsChart.data.labels = labels;
                    tdsChart.data.datasets[0].data = values;
                    tdsChart.update();
                    
                    // Update stats
                    document.getElementById('avgTds').textContent = Math.round(data.stats.avg_tds) + ' ppm';
                    document.getElementById('maxTds').textContent = Math.round(data.stats.max_tds) + ' ppm';
                    document.getElementById('minTds').textContent = Math.round(data.stats.min_tds) + ' ppm';
                    document.getElementById('totalReadings').textContent = data.stats.total_readings;
                    
                    // Update table
                    let tableHtml = '';
                    data.readings.forEach(reading => {
                        const classification = classifyTds(reading.tds_value);
                        tableHtml += `
                            <tr>
                                <td>${reading.reading_time}</td>
                                <td>${reading.tds_value}</td>
                                <td><span class="tds-level bg-${classification.class}">${classification.level}</span></td>
                                <td>${reading.analog_value}</td>
                                <td>${reading.voltage.toFixed(2)}</td>
                                <td>${reading.temperature !== null ? reading.temperature.toFixed(1) + '°C' : 'N/A'}</td>
                            </tr>
                        `;
                    });
                    document.getElementById('readingsTableBody').innerHTML = tableHtml;
                })
                .catch(error => {
                    console.error('Error fetching data:', error);
                });
        }
        
        // Start auto refresh
        function startAutoRefresh() {
            const interval = parseInt(refreshInterval.value);
            if (refreshIntervalId) {
                clearInterval(refreshIntervalId);
            }
            refreshIntervalId = setInterval(fetchData, interval);
        }
        
        // Event listeners
        autoRefreshToggle.addEventListener('change', function() {
            if (this.checked) {
                startAutoRefresh();
            } else {
                clearInterval(refreshIntervalId);
            }
        });
        
        refreshInterval.addEventListener('change', function() {
            if (autoRefreshToggle.checked) {
                startAutoRefresh();
            }
        });
        
        manualRefresh.addEventListener('click', fetchData);
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
            if (autoRefreshToggle.checked) {
                startAutoRefresh();
            }
        });
    </script>
    <?= getClientSideProtectionScript() ?>
</body>
</html>