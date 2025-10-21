<?php
require_once 'db.php';

echo "=== Map Data Setup ===\n";

// Check if locations exist
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$row = mysqli_fetch_assoc($result);
$locationCount = $row['count'];

echo "Locations with coordinates: $locationCount\n";

// If no locations, add some sample locations
if ($locationCount == 0) {
    echo "No locations found. Adding sample locations...\n";
    
    $sampleLocations = [
        ['Water Source A', '123 Main Street, Bago City', 10.5388, 122.8370],
        ['Water Source B', '456 Oak Avenue, Bago City', 10.5450, 122.8300],
        ['Water Source C', '789 Pine Road, Bago City', 10.5320, 122.8440],
        ['Water Source D', '321 Elm Street, Bago City', 10.5500, 122.8250],
        ['Water Source E', '654 Maple Drive, Bago City', 10.5280, 122.8500]
    ];
    
    $insertQuery = "INSERT INTO location (location_name, address, latitude, longitude) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insertQuery);
    
    foreach ($sampleLocations as $location) {
        mysqli_stmt_bind_param($stmt, "ssdd", $location[0], $location[1], $location[2], $location[3]);
        if (mysqli_stmt_execute($stmt)) {
            echo "Added: {$location[0]}\n";
        } else {
            echo "Failed to add: {$location[0]} - " . mysqli_error($conn) . "\n";
        }
    }
    
    mysqli_stmt_close($stmt);
    echo "Sample locations added successfully!\n";
}

// Check sensor data
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row = mysqli_fetch_assoc($result);
$sensorCount = $row['count'];

echo "Sensor data records: $sensorCount\n";

// If no sensor data, add some
if ($sensorCount == 0) {
    echo "No sensor data found. Adding sample sensor readings...\n";
    
    // Get location IDs
    $result = mysqli_query($conn, "SELECT location_id FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
    $locationIds = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $locationIds[] = $row['location_id'];
    }
    
    if (!empty($locationIds)) {
        $insertQuery = "INSERT INTO sensor_data (location_id, tds_level, turbidity, ph_level, recorded_datetime) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insertQuery);
        
        foreach ($locationIds as $locationId) {
            // Generate 5 readings per location
            for ($i = 0; $i < 5; $i++) {
                $tds = rand(100, 800);
                $turbidity = round(rand(10, 80) / 10, 1);
                $ph = round(rand(65, 85) / 10, 1);
                
                // Random datetime within last 7 days
                $randomMinutes = rand(0, 7 * 24 * 60);
                $recordedDatetime = date('Y-m-d H:i:s', time() - ($randomMinutes * 60));
                
                mysqli_stmt_bind_param($stmt, "iddds", $locationId, $tds, $turbidity, $ph, $recordedDatetime);
                if (mysqli_stmt_execute($stmt)) {
                    echo "Added sensor reading for location $locationId\n";
                }
            }
        }
        
        mysqli_stmt_close($stmt);
        echo "Sample sensor data added successfully!\n";
    }
}

// Check field workers
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM field_worker");
$row = mysqli_fetch_assoc($result);
$workerCount = $row['count'];

echo "Field workers: $workerCount\n";

// Check if users table has field workers
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'field_worker'");
$row = mysqli_fetch_assoc($result);
$userWorkerCount = $row['count'];

echo "Users with field_worker role: $userWorkerCount\n";

echo "\n=== Setup Complete ===\n";
echo "You can now access the map at: http://localhost/map.php\n";
echo "Make sure you're logged in as an admin or field worker.\n";

mysqli_close($conn);
?>
