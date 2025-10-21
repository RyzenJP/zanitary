<?php
session_start();

// For testing purposes, set a session if not exists
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'test_admin';
    $_SESSION['role'] = 'admin';
    $_SESSION['user_id'] = 1;
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$session_user_id = $_SESSION['user_id'] ?? $_SESSION['field_worker_id'] ?? null;

include 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Map</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        
        #map {
            height: 500px;
            width: 100%;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        
        .debug-info {
            background: #f8f9fa;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }
    </style>
</head>
<body>
    <h1>Debug Map Test</h1>
    
    <div class="debug-info">
        <h3>Session Info:</h3>
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($role) ?></p>
        <p><strong>User ID:</strong> <?= htmlspecialchars($session_user_id) ?></p>
    </div>
    
    <div class="debug-info">
        <h3>Database Check:</h3>
        <?php
        // Check if locations exist
        $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
        $row = mysqli_fetch_assoc($result);
        $locationCount = $row['count'];
        
        // Check if sensor data exists
        $result2 = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
        $row2 = mysqli_fetch_assoc($result2);
        $sensorCount = $row2['count'];
        ?>
        <p><strong>Locations with coordinates:</strong> <?= $locationCount ?></p>
        <p><strong>Sensor data records:</strong> <?= $sensorCount ?></p>
        
        <?php if ($locationCount == 0): ?>
            <div class="debug-info error">
                <p><strong>No locations found!</strong> The map needs locations with coordinates to display markers.</p>
                <button onclick="addSampleData()">Add Sample Data</button>
            </div>
        <?php else: ?>
            <div class="debug-info success">
                <p><strong>Locations found!</strong> The map should display markers.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="debug-info">
        <h3>API Test:</h3>
        <button onclick="testAPI()">Test API Endpoint</button>
        <div id="apiResult"></div>
    </div>
    
    <div class="debug-info">
        <h3>Map:</h3>
        <div id="map"></div>
    </div>
    
    <!-- Add Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        let map = null;
        
        function showDebugInfo(message, type = 'info') {
            const div = document.createElement('div');
            div.className = `debug-info ${type}`;
            div.innerHTML = `<p>${message}</p>`;
            document.body.appendChild(div);
        }
        
        async function testAPI() {
            try {
                const response = await fetch('/api/get_latest_readings.php', {
                    credentials: 'same-origin'
                });
                
                const resultDiv = document.getElementById('apiResult');
                
                if (!response.ok) {
                    resultDiv.innerHTML = `<div class="error">API Error: ${response.status} ${response.statusText}</div>`;
                    return;
                }
                
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `<div class="success">API Success! Found ${data.locations.length} locations.</div>`;
                    console.log('API Response:', data);
                } else {
                    resultDiv.innerHTML = `<div class="error">API Error: ${data.error}</div>`;
                }
            } catch (error) {
                document.getElementById('apiResult').innerHTML = `<div class="error">API Test Failed: ${error.message}</div>`;
            }
        }
        
        function addSampleData() {
            // This would normally call a PHP script to add sample data
            showDebugInfo('Sample data addition would be implemented here. Please run setup_map_data.php manually.', 'info');
        }
        
        function initializeMap() {
            try {
                // Initialize the map
                map = L.map('map').setView([12.8797, 121.7740], 6);
                
                // Add tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                
                showDebugInfo('Map initialized successfully!', 'success');
                
                // Try to load data
                loadMapData();
                
            } catch (error) {
                showDebugInfo(`Map initialization failed: ${error.message}`, 'error');
            }
        }
        
        async function loadMapData() {
            try {
                const response = await fetch('/api/get_latest_readings.php', {
                    credentials: 'same-origin'
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success && data.locations.length > 0) {
                    data.locations.forEach(location => {
                        if (location.latitude && location.longitude) {
                            const marker = L.marker([location.latitude, location.longitude])
                                .addTo(map)
                                .bindPopup(`
                                    <div>
                                        <h6><strong>${location.name}</strong></h6>
                                        <p><strong>Address:</strong> ${location.address}</p>
                                        <p><strong>Status:</strong> ${location.status}</p>
                                        ${location.tds_level !== null ? `<p><strong>TDS:</strong> ${location.tds_level} ppm</p>` : ''}
                                        ${location.turbidity !== null ? `<p><strong>Turbidity:</strong> ${location.turbidity} NTU</p>` : ''}
                                    </div>
                                `);
                        }
                    });
                    
                    showDebugInfo(`Added ${data.locations.length} markers to the map!`, 'success');
                } else {
                    showDebugInfo('No location data found to display on map.', 'info');
                }
            } catch (error) {
                showDebugInfo(`Failed to load map data: ${error.message}`, 'error');
            }
        }
        
        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', () => {
            initializeMap();
        });
    </script>
</body>
</html>
