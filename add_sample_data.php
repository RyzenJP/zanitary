<?php
require_once 'db.php';

echo "<h2>Adding Sample Data for Map</h2>";

// Check if locations exist
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$row = mysqli_fetch_assoc($result);
$locationCount = $row['count'];

echo "<p>Current locations with coordinates: $locationCount</p>";

// If no locations, add some sample locations
if ($locationCount == 0) {
    echo "<p>No locations found. Adding sample locations...</p>";
    
    $sampleLocations = [
        ['Water Source A', 'Poblacion, Bago City', 10.5388, 122.8370],
        ['Water Source B', 'Barangay Abuanan, Bago City', 10.5450, 122.8300],
        ['Water Source C', 'Barangay Alianza, Bago City', 10.5320, 122.8440],
        ['Water Source D', 'Barangay Antipuluan, Bago City', 10.5500, 122.8250],
        ['Water Source E', 'Barangay Balingasag, Bago City', 10.5280, 122.8500],
        ['Water Source F', 'Barangay Bagroy, Bago City', 10.5420, 122.8350],
        ['Water Source G', 'Barangay Binubuhan, Bago City', 10.5350, 122.8400],
        ['Water Source H', 'Barangay Busay, Bago City', 10.5480, 122.8280],
        ['Water Source I', 'Barangay Calumangan, Bago City', 10.5250, 122.8450],
        ['Water Source J', 'Barangay Caridad, Bago City', 10.5520, 122.8220]
    ];
    
    $insertQuery = "INSERT INTO location (location_name, address, latitude, longitude) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insertQuery);
    
    foreach ($sampleLocations as $location) {
        mysqli_stmt_bind_param($stmt, "ssdd", $location[0], $location[1], $location[2], $location[3]);
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✓ Added: {$location[0]}</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to add: {$location[0]} - " . mysqli_error($conn) . "</p>";
        }
    }
    
    mysqli_stmt_close($stmt);
    echo "<p style='color: green;'><strong>Sample locations added successfully!</strong></p>";
} else {
    echo "<p style='color: blue;'>Locations already exist. Skipping location creation.</p>";
}

// Check sensor data
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row = mysqli_fetch_assoc($result);
$sensorCount = $row['count'];

echo "<p>Current sensor data records: $sensorCount</p>";

// If no sensor data, add some
if ($sensorCount == 0) {
    echo "<p>No sensor data found. Adding sample sensor readings...</p>";
    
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
            // Generate 3 readings per location
            for ($i = 0; $i < 3; $i++) {
                $tds = rand(100, 800);
                $turbidity = round(rand(10, 80) / 10, 1);
                $ph = round(rand(65, 85) / 10, 1);
                
                // Random datetime within last 7 days
                $randomMinutes = rand(0, 7 * 24 * 60);
                $recordedDatetime = date('Y-m-d H:i:s', time() - ($randomMinutes * 60));
                
                mysqli_stmt_bind_param($stmt, "iddds", $locationId, $tds, $turbidity, $ph, $recordedDatetime);
                if (mysqli_stmt_execute($stmt)) {
                    echo "<p style='color: green;'>✓ Added sensor reading for location $locationId</p>";
                } else {
                    echo "<p style='color: red;'>✗ Failed to add sensor reading for location $locationId</p>";
                }
            }
        }
        
        mysqli_stmt_close($stmt);
        echo "<p style='color: green;'><strong>Sample sensor data added successfully!</strong></p>";
    } else {
        echo "<p style='color: red;'>No locations found to add sensor data to.</p>";
    }
} else {
    echo "<p style='color: blue;'>Sensor data already exists. Skipping sensor data creation.</p>";
}

// Final check
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$row = mysqli_fetch_assoc($result);
$finalLocationCount = $row['count'];

$result2 = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row2 = mysqli_fetch_assoc($result2);
$finalSensorCount = $row2['count'];

echo "<h3>Final Status:</h3>";
echo "<p><strong>Locations with coordinates:</strong> $finalLocationCount</p>";
echo "<p><strong>Sensor data records:</strong> $finalSensorCount</p>";

if ($finalLocationCount > 0) {
    echo "<p style='color: green;'><strong>✓ Map should now work! Visit <a href='map.php'>map.php</a> or <a href='debug_map.php'>debug_map.php</a></strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Still no locations found. Check database connection.</strong></p>";
}

mysqli_close($conn);
?>
