<?php
// Mock data generator for sensor readings
// Usage: php send_mock_readings.php --count=100 --location=5

// Parse command line arguments
$options = getopt('', ['count:', 'location:']);
$count = isset($options['count']) ? (int)$options['count'] : 50;
$location_id = isset($options['location']) ? (int)$options['location'] : null;

// Include database connection
require_once __DIR__ . '/../../db.php';

echo "=== Mock Sensor Data Generator ===\n";
echo "Count: $count\n";
echo "Location ID: " . ($location_id ?: 'All locations') . "\n\n";

try {
    // Get available location IDs
    $location_query = "SELECT location_id FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL";
    if ($location_id) {
        $location_query .= " AND location_id = $location_id";
    }
    
    $location_result = mysqli_query($conn, $location_query);
    if (!$location_result) {
        throw new Exception("Failed to get locations: " . mysqli_error($conn));
    }
    
    $locations = [];
    while ($row = mysqli_fetch_assoc($location_result)) {
        $locations[] = $row['location_id'];
    }
    
    if (empty($locations)) {
        echo "No locations found with coordinates!\n";
        exit(1);
    }
    
    echo "Found " . count($locations) . " location(s)\n";
    
    // Prepare insert statement
    $insert_query = "
        INSERT INTO sensor_data (location_id, tds_level, turbidity, ph_level, recorded_datetime)
        VALUES (?, ?, ?, ?, ?)
    ";
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    
    if (!$insert_stmt) {
        throw new Exception("Failed to prepare statement: " . mysqli_error($conn));
    }
    
    $inserted = 0;
    $start_time = microtime(true);
    
    for ($i = 0; $i < $count; $i++) {
        // Random location (if not specified)
        $current_location = $location_id ?: $locations[array_rand($locations)];
        
        // Generate random sensor values
        $tds = rand(100, 1500); // 100-1500 ppm
        $turbidity = round(rand(2, 500) / 10, 1); // 0.2-50 NTU
        $ph = round(rand(60, 85) / 10, 1); // 6.0-8.5 pH
        
        // Random datetime within last 7 days
        $random_minutes = rand(0, 7 * 24 * 60); // 0 to 7 days in minutes
        $recorded_datetime = date('Y-m-d H:i:s', time() - ($random_minutes * 60));
        
        mysqli_stmt_bind_param($insert_stmt, "iddds", 
            $current_location, $tds, $turbidity, $ph, $recorded_datetime);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            $inserted++;
            if ($inserted % 10 == 0) {
                echo "Inserted $inserted records...\n";
            }
        } else {
            echo "Failed to insert record: " . mysqli_stmt_error($insert_stmt) . "\n";
        }
    }
    
    mysqli_stmt_close($insert_stmt);
    
    $end_time = microtime(true);
    $duration = round($end_time - $start_time, 2);
    
    echo "\n=== COMPLETED ===\n";
    echo "Successfully inserted: $inserted records\n";
    echo "Duration: {$duration}s\n";
    echo "Average: " . round($inserted / $duration, 1) . " records/second\n\n";
    
    // Show sample API calls
    echo "=== SAMPLE API CALLS ===\n";
    echo "Get latest readings:\n";
    echo "curl -i -b \"PHPSESSID=your-session\" \"http://localhost/api/get_latest_readings.php\"\n\n";
    
    echo "Get readings history for location $current_location:\n";
    echo "curl -i -b \"PHPSESSID=your-session\" \"http://localhost/api/get_readings_history.php?location_id=$current_location\"\n\n";
    
    echo "Get field workers (admin only):\n";
    echo "curl -i -b \"PHPSESSID=your-session\" \"http://localhost/api/get_field_workers.php\"\n\n";
    
    echo "Create task (admin only):\n";
    echo "curl -i -b \"PHPSESSID=your-session\" -X POST -H \"Content-Type: application/json\" \\\n";
    echo "  -d '{\"location_id\":$current_location,\"assigned_to\":1,\"task_description\":\"Test task\"}' \\\n";
    echo "  \"http://localhost/api/create_task.php\"\n\n";
    
    echo "Update task status:\n";
    echo "curl -i -b \"PHPSESSID=your-session\" -X POST -H \"Content-Type: application/json\" \\\n";
    echo "  -d '{\"task_id\":1,\"status\":\"In Progress\"}' \\\n";
    echo "  \"http://localhost/api/update_task_status.php\"\n\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

mysqli_close($conn);
?>
