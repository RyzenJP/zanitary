<?php
require_once 'db.php';

echo "<h2>Setting up Database for Map System</h2>";

// 1. Create field_worker_locations table
echo "<h3>1. Creating field_worker_locations table...</h3>";
$createTableSQL = "
CREATE TABLE IF NOT EXISTS `field_worker_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `field_worker_id` int(11) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `status` enum('active','inactive','busy','offline') DEFAULT 'active',
  `current_task_id` int(11) DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `field_worker_id` (`field_worker_id`),
  KEY `idx_location` (`latitude`,`longitude`),
  KEY `idx_status` (`status`),
  KEY `idx_last_updated` (`last_updated`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if (mysqli_query($conn, $createTableSQL)) {
    echo "<p style='color: green;'>✓ field_worker_locations table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating field_worker_locations table: " . mysqli_error($conn) . "</p>";
}

// 2. Create location table if it doesn't exist
echo "<h3>2. Creating location table...</h3>";
$createLocationTableSQL = "
CREATE TABLE IF NOT EXISTS `location` (
  `location_id` int(11) NOT NULL AUTO_INCREMENT,
  `location_name` varchar(255) NOT NULL,
  `address` text,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`location_id`),
  KEY `idx_coordinates` (`latitude`,`longitude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if (mysqli_query($conn, $createLocationTableSQL)) {
    echo "<p style='color: green;'>✓ location table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating location table: " . mysqli_error($conn) . "</p>";
}

// 3. Create sensor_data table if it doesn't exist
echo "<h3>3. Creating sensor_data table...</h3>";
$createSensorDataTableSQL = "
CREATE TABLE IF NOT EXISTS `sensor_data` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `location_id` int(11) NOT NULL,
  `tds_level` decimal(8,2) DEFAULT NULL,
  `turbidity` decimal(8,2) DEFAULT NULL,
  `ph_level` decimal(4,2) DEFAULT NULL,
  `recorded_datetime` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_location_datetime` (`location_id`,`recorded_datetime`),
  KEY `idx_datetime` (`recorded_datetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if (mysqli_query($conn, $createSensorDataTableSQL)) {
    echo "<p style='color: green;'>✓ sensor_data table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating sensor_data table: " . mysqli_error($conn) . "</p>";
}

// 4. Create sanitation_task table if it doesn't exist
echo "<h3>4. Creating sanitation_task table...</h3>";
$createTaskTableSQL = "
CREATE TABLE IF NOT EXISTS `sanitation_task` (
  `task_id` int(11) NOT NULL AUTO_INCREMENT,
  `location_id` int(11) NOT NULL,
  `field_worker` int(11) DEFAULT NULL,
  `task_description` text NOT NULL,
  `task_status` enum('Pending','In Progress','Completed','Cancelled') DEFAULT 'Pending',
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `assigned_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` date DEFAULT NULL,
  `completed_date` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`task_id`),
  KEY `idx_location` (`location_id`),
  KEY `idx_field_worker` (`field_worker`),
  KEY `idx_status` (`task_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if (mysqli_query($conn, $createTaskTableSQL)) {
    echo "<p style='color: green;'>✓ sanitation_task table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating sanitation_task table: " . mysqli_error($conn) . "</p>";
}

// 5. Check if we have any locations
echo "<h3>5. Checking for existing locations...</h3>";
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$row = mysqli_fetch_assoc($result);
$locationCount = $row['count'];

echo "<p>Current locations with coordinates: $locationCount</p>";

// 6. Add sample locations if none exist
if ($locationCount == 0) {
    echo "<h3>6. Adding sample locations...</h3>";
    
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

// 7. Check if we have any sensor data
echo "<h3>7. Checking for existing sensor data...</h3>";
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row = mysqli_fetch_assoc($result);
$sensorCount = $row['count'];

echo "<p>Current sensor data records: $sensorCount</p>";

// 8. Add sample sensor data if none exist
if ($sensorCount == 0) {
    echo "<h3>8. Adding sample sensor readings...</h3>";
    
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

// 9. Add sample field worker locations
echo "<h3>9. Adding sample field worker locations...</h3>";

// First, check if we have any field workers in the users table
        $result = mysqli_query($conn, "SELECT id, username, name as full_name FROM users WHERE role = 'field_worker' AND is_active = 1");
$fieldWorkers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $fieldWorkers[] = $row;
}

if (!empty($fieldWorkers)) {
    $insertQuery = "INSERT INTO field_worker_locations (field_worker_id, latitude, longitude, status) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude), status = VALUES(status), last_updated = NOW()";
    $stmt = mysqli_prepare($conn, $insertQuery);
    
    foreach ($fieldWorkers as $worker) {
        // Random location within Bago City
        $lat = 10.5388 + (rand(-50, 50) / 1000);
        $lng = 122.8370 + (rand(-50, 50) / 1000);
        $status = ['active', 'busy', 'inactive'][rand(0, 2)];
        
        mysqli_stmt_bind_param($stmt, "idds", $worker['id'], $lat, $lng, $status);
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✓ Added location for field worker: {$worker['full_name']}</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to add location for field worker: {$worker['full_name']}</p>";
        }
    }
    
    mysqli_stmt_close($stmt);
} else {
    echo "<p style='color: orange;'>No field workers found in users table. Skipping field worker location creation.</p>";
}

// 10. Final status check
echo "<h3>10. Final Status Check</h3>";

$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$row = mysqli_fetch_assoc($result);
$finalLocationCount = $row['count'];

$result2 = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row2 = mysqli_fetch_assoc($result2);
$finalSensorCount = $row2['count'];

$result3 = mysqli_query($conn, "SELECT COUNT(*) as count FROM field_worker_locations");
$row3 = mysqli_fetch_assoc($result3);
$finalFieldWorkerCount = $row3['count'];

echo "<p><strong>Locations with coordinates:</strong> $finalLocationCount</p>";
echo "<p><strong>Sensor data records:</strong> $finalSensorCount</p>";
echo "<p><strong>Field worker locations:</strong> $finalFieldWorkerCount</p>";

if ($finalLocationCount > 0) {
    echo "<p style='color: green;'><strong>✓ Database setup complete! The map should now work.</strong></p>";
    echo "<p><a href='map.php' style='color: blue; text-decoration: underline;'>Click here to go to the map</a></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Still no locations found. Check database connection.</strong></p>";
}

mysqli_close($conn);
?>
