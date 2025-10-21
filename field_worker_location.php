<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'field_worker') {
    header('Location: login.php');
    exit();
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
    <title>Field Worker Location Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #locationMap {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .status-indicator {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
        }
        .status-active { background-color: #28a745; }
        .status-busy { background-color: #ffc107; }
        .status-inactive { background-color: #6c757d; }
        .status-offline { background-color: #dc3545; }
        .location-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">
                    <i class="bi bi-geo-alt"></i>
                    Field Worker Location Tracker
                </h1>
                
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>Welcome, <?= htmlspecialchars($username) ?>!</strong> 
                    This page allows you to update your location and status. Your location will be visible to administrators on the main map.
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-map"></i>
                                    Your Current Location
                                </h5>
                            </div>
                            <div class="card-body">
                                <div id="locationMap"></div>
                                
                                <div class="location-info">
                                    <h6>Location Details:</h6>
                                    <p><strong>Latitude:</strong> <span id="currentLat">Loading...</span></p>
                                    <p><strong>Longitude:</strong> <span id="currentLng">Loading...</span></p>
                                    <p><strong>Address:</strong> <span id="currentAddress">Loading...</span></p>
                                    <p><strong>Last Updated:</strong> <span id="lastUpdated">Never</span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-sliders"></i>
                                    Status & Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form id="locationForm">
                                    <div class="mb-3">
                                        <label for="statusSelect" class="form-label">Current Status</label>
                                        <select class="form-select" id="statusSelect" name="status">
                                            <option value="active">🟢 Available</option>
                                            <option value="busy">🟡 Working</option>
                                            <option value="inactive">⏸️ Inactive</option>
                                            <option value="offline">🔴 Offline</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="currentTask" class="form-label">Current Task (Optional)</label>
                                        <select class="form-select" id="currentTask" name="current_task_id">
                                            <option value="">No current task</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="updateInterval" class="form-label">Location Update Interval</label>
                                        <select class="form-select" id="updateInterval" name="update_interval">
                                            <option value="30">30 seconds</option>
                                            <option value="60" selected>1 minute</option>
                                            <option value="300">5 minutes</option>
                                            <option value="600">10 minutes</option>
                                        </select>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-primary" id="updateLocationBtn">
                                            <i class="bi bi-geo-alt"></i>
                                            Update Location Now
                                        </button>
                                        <button type="button" class="btn btn-success" id="startTrackingBtn">
                                            <i class="bi bi-play-circle"></i>
                                            Start Auto Tracking
                                        </button>
                                        <button type="button" class="btn btn-danger" id="stopTrackingBtn" style="display: none;">
                                            <i class="bi bi-stop-circle"></i>
                                            Stop Auto Tracking
                                        </button>
                                    </div>
                                </form>
                                
                                <div class="mt-3">
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <strong>Note:</strong> Location tracking requires GPS access. Please allow location access in your browser.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let map, marker, watchId;
        let currentPosition = null;
        let isTracking = false;
        let updateInterval = 60000; // 1 minute default

        // Initialize map
        function initMap() {
            // Bago City bounds for map restriction
            const bagoCityBounds = [
                [10.41, 122.72], // Southwest corner
                [10.68, 123.1]   // Northeast corner
            ];
            
            map = L.map('locationMap').setView([10.5388, 122.8370], 13); // Bago City center
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Set map bounds to Bago City
            map.setMaxBounds(bagoCityBounds);
            
            // Add Bago City boundary rectangle
            L.rectangle(bagoCityBounds, {
                color: "#3b82f6",
                weight: 2,
                fillColor: "#3b82f6",
                fillOpacity: 0.05
            }).addTo(map);
        }

        // Get current location
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        currentPosition = position;
                        updateLocationDisplay(position);
                        updateLocationOnServer(position);
                    },
                    (error) => {
                        console.error('Error getting location:', error);
                        alert('Error getting location: ' + error.message);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 300000 // 5 minutes
                    }
                );
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        }

        // Update location display
        function updateLocationDisplay(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            document.getElementById('currentLat').textContent = lat.toFixed(6);
            document.getElementById('currentLng').textContent = lng.toFixed(6);
            document.getElementById('lastUpdated').textContent = new Date().toLocaleString();
            
            // Update map marker
            if (marker) {
                map.removeLayer(marker);
            }
            
            marker = L.marker([lat, lng]).addTo(map);
            map.setView([lat, lng], 15);
            
            // Get address using reverse geocoding
            getAddressFromCoords(lat, lng);
        }

        // Get address from coordinates
        function getAddressFromCoords(lat, lng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    if (data.display_name) {
                        document.getElementById('currentAddress').textContent = data.display_name;
                    } else {
                        document.getElementById('currentAddress').textContent = 'Address not available';
                    }
                })
                .catch(error => {
                    console.error('Error getting address:', error);
                    document.getElementById('currentAddress').textContent = 'Address not available';
                });
        }

        // Update location on server
        function updateLocationOnServer(position) {
            const status = document.getElementById('statusSelect').value;
            const currentTaskId = document.getElementById('currentTask').value || null;
            
            fetch('/api/update_field_worker_location.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    status: status,
                    current_task_id: currentTaskId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Location updated successfully');
                } else {
                    console.error('Failed to update location:', data.error);
                }
            })
            .catch(error => {
                console.error('Error updating location:', error);
            });
        }

        // Start auto tracking
        function startTracking() {
            if (!isTracking) {
                isTracking = true;
                document.getElementById('startTrackingBtn').style.display = 'none';
                document.getElementById('stopTrackingBtn').style.display = 'block';
                
                // Get initial location
                getCurrentLocation();
                
                // Set up periodic updates
                watchId = setInterval(() => {
                    if (currentPosition) {
                        updateLocationOnServer(currentPosition);
                    }
                }, updateInterval);
                
                console.log('Auto tracking started');
            }
        }

        // Stop auto tracking
        function stopTracking() {
            if (isTracking) {
                isTracking = false;
                document.getElementById('startTrackingBtn').style.display = 'block';
                document.getElementById('stopTrackingBtn').style.display = 'none';
                
                if (watchId) {
                    clearInterval(watchId);
                    watchId = null;
                }
                
                console.log('Auto tracking stopped');
            }
        }

        // Load assigned tasks
        function loadAssignedTasks() {
            fetch('/api/get_field_worker_tasks.php', {
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const select = document.getElementById('currentTask');
                    select.innerHTML = '<option value="">No current task</option>';
                    
                    data.tasks.forEach(task => {
                        const option = document.createElement('option');
                        option.value = task.task_id;
                        option.textContent = `${task.task_description} (${task.task_status})`;
                        select.appendChild(option);
                    });
                }
            })
            .catch(error => {
                console.error('Error loading tasks:', error);
            });
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            loadAssignedTasks();
            
            document.getElementById('updateLocationBtn').addEventListener('click', getCurrentLocation);
            document.getElementById('startTrackingBtn').addEventListener('click', startTracking);
            document.getElementById('stopTrackingBtn').addEventListener('click', stopTracking);
            
            document.getElementById('updateInterval').addEventListener('change', function() {
                updateInterval = parseInt(this.value) * 1000;
                if (isTracking) {
                    stopTracking();
                    startTracking();
                }
            });
            
            document.getElementById('statusSelect').addEventListener('change', function() {
                if (currentPosition) {
                    updateLocationOnServer(currentPosition);
                }
            });
            
            document.getElementById('currentTask').addEventListener('change', function() {
                if (currentPosition) {
                    updateLocationOnServer(currentPosition);
                }
            });
        });
    </script>
</body>
</html>
