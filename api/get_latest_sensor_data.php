<?php
// API endpoint to get latest sensor data for real-time display
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../db.php';

$response = ['success' => true, 'data' => []];

try {
    // Get latest TDS reading
    $tds_sql = "SELECT 
        t.tds_value,
        t.voltage,
        t.reading_time,
        t.device_id,
        t.location_id,
        m.address as location_name,
        m.lat,
        m.lng
    FROM tds_readings t
    LEFT JOIN markers m ON t.location_id = m.id
    ORDER BY t.reading_time DESC
    LIMIT 1";
    
    $result = $conn->query($tds_sql);
    if ($result && $result->num_rows > 0) {
        $response['data']['tds'] = $result->fetch_assoc();
    }
    
    // Get latest turbidity reading
    $turbidity_sql = "SELECT 
        t.ntu_value,
        t.voltage,
        t.water_quality,
        t.reading_time,
        t.device_id,
        t.location_id,
        m.address as location_name,
        m.lat,
        m.lng
    FROM turbidity_readings t
    LEFT JOIN markers m ON t.location_id = m.id
    ORDER BY t.reading_time DESC
    LIMIT 1";
    
    $result = $conn->query($turbidity_sql);
    if ($result && $result->num_rows > 0) {
        $response['data']['turbidity'] = $result->fetch_assoc();
    }
    
    // Get device status
    $devices_sql = "SELECT 
        device_id,
        device_name,
        status,
        last_seen,
        location_id
    FROM sensor_devices
    WHERE status = 'active'
    ORDER BY last_seen DESC";
    
    $result = $conn->query($devices_sql);
    $devices = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $devices[] = $row;
        }
    }
    $response['data']['devices'] = $devices;
    
    // Get active alerts count
    $alerts_sql = "SELECT COUNT(*) as active_alerts FROM sensor_alerts WHERE is_resolved = FALSE";
    $result = $conn->query($alerts_sql);
    if ($result) {
        $response['data']['active_alerts'] = $result->fetch_assoc()['active_alerts'];
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Database error: ' . $e->getMessage();
    http_response_code(500);
}

echo json_encode($response);
$conn->close();
?>

