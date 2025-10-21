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
    <title>Map Test</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Leaflet MarkerCluster CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        
        .controls {
            margin-bottom: 20px;
        }
        
        .status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
        }
        
        .status.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .custom-marker-icon {
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            color: white;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
            border: 2px solid white;
        }
    </style>
</head>
<body>
    <h1>Map Test Page</h1>
    
    <div class="controls">
        <button onclick="testAPI()">Test API</button>
        <button onclick="loadMap()">Load Map</button>
        <button onclick="clearMap()">Clear Map</button>
    </div>
    
    <div id="status"></div>
    
    <div id="map"></div>
    
    <!-- Add Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Leaflet MarkerCluster JS -->
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <!-- Leaflet Heat JS -->
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    
    <!-- Inject current user data -->
    <script>
        window.CURRENT_USER = <?= json_encode(['role'=>$role,'id'=>$session_user_id]); ?>;
    </script>
    
    <script>
        let map = null;
        let markerClusterGroup = null;
        
        function showStatus(message, type = 'success') {
            const statusDiv = document.getElementById('status');
            statusDiv.innerHTML = `<div class="status ${type}">${message}</div>`;
        }
        
        async function testAPI() {
            try {
                showStatus('Testing API...', 'success');
                
                const response = await fetch('/api/get_latest_readings.php', {
                    credentials: 'same-origin'
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    showStatus(`API Test Successful! Found ${data.locations.length} locations.`, 'success');
                    console.log('API Response:', data);
                } else {
                    throw new Error(data.error || 'API returned error');
                }
            } catch (error) {
                console.error('API Test Error:', error);
                showStatus(`API Test Failed: ${error.message}`, 'error');
            }
        }
        
        async function loadMap() {
            try {
                showStatus('Loading map...', 'success');
                
                // Initialize map
                if (!map) {
                    map = L.map('map').setView([12.8797, 121.7740], 6);
                    
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                    }).addTo(map);
                    
                    markerClusterGroup = L.markerClusterGroup({
                        chunkedLoading: true,
                        maxClusterRadius: 50
                    });
                    map.addLayer(markerClusterGroup);
                }
                
                // Load data
                const response = await fetch('/api/get_latest_readings.php', {
                    credentials: 'same-origin'
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    // Clear existing markers
                    markerClusterGroup.clearLayers();
                    
                    // Add markers
                    data.locations.forEach(location => {
                        if (location.latitude && location.longitude) {
                            const status = location.status || 'no-data';
                            const color = getStatusColor(status);
                            const icon = getStatusIcon(status);
                            
                            const markerIcon = L.divIcon({
                                html: `<div class="custom-marker-icon" style="background-color: ${color}; width: 30px; height: 30px; line-height: 30px;">${icon}</div>`,
                                className: 'water-source-marker',
                                iconSize: [30, 30],
                                iconAnchor: [15, 15]
                            });
                            
                            const marker = L.marker([location.latitude, location.longitude], { icon: markerIcon });
                            
                            const popupContent = `
                                <div>
                                    <h6><strong>${location.name}</strong></h6>
                                    <p><strong>Address:</strong> ${location.address}</p>
                                    <p><strong>Status:</strong> ${status}</p>
                                    ${location.tds_level !== null ? `<p><strong>TDS:</strong> ${location.tds_level} ppm</p>` : ''}
                                    ${location.turbidity !== null ? `<p><strong>Turbidity:</strong> ${location.turbidity} NTU</p>` : ''}
                                    ${location.ph_level !== null ? `<p><strong>pH:</strong> ${location.ph_level}</p>` : ''}
                                </div>
                            `;
                            
                            marker.bindPopup(popupContent);
                            markerClusterGroup.addLayer(marker);
                        }
                    });
                    
                    showStatus(`Map loaded successfully! Added ${data.locations.length} markers.`, 'success');
                } else {
                    throw new Error(data.error || 'Failed to load data');
                }
            } catch (error) {
                console.error('Map Load Error:', error);
                showStatus(`Map Load Failed: ${error.message}`, 'error');
            }
        }
        
        function clearMap() {
            if (markerClusterGroup) {
                markerClusterGroup.clearLayers();
            }
            showStatus('Map cleared.', 'success');
        }
        
        function getStatusColor(status) {
            switch (status) {
                case 'safe': return '#28a745';
                case 'warning': return '#ffc107';
                case 'unsafe': return '#dc3545';
                default: return '#6c757d';
            }
        }
        
        function getStatusIcon(status) {
            switch (status) {
                case 'safe': return '💧';
                case 'warning': return '⚠️';
                case 'unsafe': return '🚨';
                default: return '❓';
            }
        }
        
        // Auto-load map on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadMap();
        });
    </script>
</body>
</html>
