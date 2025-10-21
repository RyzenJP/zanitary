<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$session_user_id = $_SESSION['user_id'] ?? $_SESSION['field_worker_id'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Map Test</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #map {
            height: 500px;
            width: 100%;
            border: 2px solid red;
        }
        body {
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        .info {
            background: #f0f0f0;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <h1>Simple Map Test</h1>
    
    <div class="info">
        <h3>Session Info:</h3>
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($role) ?></p>
        <p><strong>User ID:</strong> <?= htmlspecialchars($session_user_id) ?></p>
    </div>

    <div class="info">
        <h3>Map Container:</h3>
        <p>Below is the map container (should be visible with red border):</p>
    </div>

    <div id="map"></div>

    <div class="info">
        <h3>Console Output:</h3>
        <p>Check browser console (F12) for any JavaScript errors.</p>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        console.log('Script loaded');
        
        // Test if Leaflet is available
        if (typeof L !== 'undefined') {
            console.log('Leaflet loaded successfully');
            
            try {
                // Initialize map centered on Bago City
                const map = L.map('map').setView([10.5388, 122.8370], 12);
                console.log('Map initialized');
                
                // Add tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                console.log('Tile layer added');
                
                // Add Bago City boundary
                const bagoCityBounds = [
                    [10.45, 122.75], // Southwest corner
                    [10.65, 122.95]  // Northeast corner
                ];
                
                L.rectangle(bagoCityBounds, {
                    color: "#3b82f6",
                    weight: 2,
                    fillColor: "#3b82f6",
                    fillOpacity: 0.05
                }).addTo(map);
                console.log('Bago City boundary added');
                
                // Add a test marker
                L.marker([10.5388, 122.8370]).addTo(map)
                    .bindPopup('Test Marker - Bago City Center')
                    .openPopup();
                console.log('Test marker added');
                
            } catch (error) {
                console.error('Error initializing map:', error);
                document.body.innerHTML += '<div style="color: red; padding: 10px; background: #ffe6e6; margin: 10px 0;">Error: ' + error.message + '</div>';
            }
        } else {
            console.error('Leaflet not loaded');
            document.body.innerHTML += '<div style="color: red; padding: 10px; background: #ffe6e6; margin: 10px 0;">Error: Leaflet library not loaded</div>';
        }
    </script>
</body>
</html>
