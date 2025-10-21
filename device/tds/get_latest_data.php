<?php
/**
 * TDS (Total Dissolved Solids) Latest Data API
 * Returns the latest TDS sensor readings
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
    
    // Get latest TDS readings from the database
    $query = "SELECT 
                id,
                device_id,
                tds_value,
                analog_value,
                voltage,
                reading_time
              FROM tds_readings 
              ORDER BY reading_time DESC 
              LIMIT 50";
    
    // Now fetch the actual data
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Failed to fetch TDS data: ' . $conn->error);
    }
    
    $readings = [];
    while ($row = $result->fetch_assoc()) {
        $readings[] = [
            'id' => (int)$row['id'],
            'device_id' => $row['device_id'],
            'tds_value' => (float)$row['tds_value'],
            'analog_value' => (int)$row['analog_value'],
            'voltage' => (float)$row['voltage'],
            'reading_time' => $row['reading_time']
        ];
    }
    
    // Calculate statistics
    $stats_query = "SELECT 
                      AVG(tds_value) as avg_tds,
                      MIN(tds_value) as min_tds,
                      MAX(tds_value) as max_tds,
                      COUNT(*) as total_readings
                    FROM tds_readings";
    
    $stats_result = $conn->query($stats_query);
    $statistics = [];
    $total_readings = 0;
    
    if ($stats_result) {
        $row = $stats_result->fetch_assoc();
        $statistics = [
            'avg_tds' => (float)$row['avg_tds'],
            'min_tds' => (float)$row['min_tds'],
            'max_tds' => (float)$row['max_tds'],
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
