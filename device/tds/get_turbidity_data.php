<?php
/**
 * Turbidity Data API
 * Returns turbidity sensor readings
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Include database connection
    include_once __DIR__ . '/../../db.php';
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Get latest turbidity readings from the database
    $query = "SELECT 
                id,
                device_id,
                ntu_value,
                analog_value,
                sensor_voltage,
                reading_time
              FROM turbidity_readings 
              ORDER BY reading_time DESC 
              LIMIT 50";
    
    // Now fetch the actual data
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Failed to fetch turbidity data: ' . $conn->error);
    }
    
    $readings = [];
    while ($row = $result->fetch_assoc()) {
        $readings[] = [
            'id' => (int)$row['id'],
            'device_id' => $row['device_id'],
            'ntu_value' => (float)$row['ntu_value'],
            'analog_value' => (int)$row['analog_value'],
            'sensor_voltage' => (float)$row['sensor_voltage'],
            'reading_time' => $row['reading_time']
        ];
    }
    
    // Calculate statistics
    $stats_query = "SELECT 
                      AVG(ntu_value) as avg_turbidity,
                      MIN(ntu_value) as min_turbidity,
                      MAX(ntu_value) as max_turbidity,
                      COUNT(*) as total_readings
                    FROM turbidity_readings";
    
    $stats_result = $conn->query($stats_query);
    $statistics = [];
    $total_readings = 0;
    
    if ($stats_result) {
        $row = $stats_result->fetch_assoc();
        $statistics = [
            'avg_turbidity' => (float)$row['avg_turbidity'],
            'min_turbidity' => (float)$row['min_turbidity'],
            'max_turbidity' => (float)$row['max_turbidity'],
            'count' => (int)$row['total_readings']
        ];
        $total_readings = $row['total_readings'];
    }
    
    // Get latest reading for current status
    $latest = !empty($readings) ? $readings[0] : null;
    
    echo json_encode([
        'success' => true,
        'data' => $readings,
        'latest' => $latest,
        'statistics' => $statistics,
        'total_readings' => $total_readings,
        'timestamp' => date('Y-m-d H:i:s'),
        'status' => 'active'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
