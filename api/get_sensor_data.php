<?php
// API endpoint to get sensor data for the main system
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

// Get parameters
$sensor_type = isset($_GET['type']) ? $_GET['type'] : 'all'; // tds, turbidity, all
$location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : null;
$device_id = isset($_GET['device_id']) ? $_GET['device_id'] : null;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
$hours = isset($_GET['hours']) ? intval($_GET['hours']) : 24;

$response = ['success' => true, 'data' => []];

try {
    // Get TDS data
    if ($sensor_type === 'all' || $sensor_type === 'tds') {
        $tds_sql = "SELECT 
            t.id,
            t.tds_value,
            t.analog_value,
            t.voltage,
            t.reading_time,
            t.device_id,
            t.location_id,
            m.address as location_name,
            m.lat,
            m.lng
        FROM tds_readings t
        LEFT JOIN markers m ON t.location_id = m.id
        WHERE t.reading_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
        
        $params = [$hours];
        $types = "i";
        
        if ($location_id) {
            $tds_sql .= " AND t.location_id = ?";
            $params[] = $location_id;
            $types .= "i";
        }
        
        if ($device_id) {
            $tds_sql .= " AND t.device_id = ?";
            $params[] = $device_id;
            $types .= "s";
        }
        
        $tds_sql .= " ORDER BY t.reading_time DESC LIMIT ?";
        $params[] = $limit;
        $types .= "i";
        
        $stmt = $conn->prepare($tds_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $tds_data = [];
        while ($row = $result->fetch_assoc()) {
            $tds_data[] = $row;
        }
        $stmt->close();
        
        $response['data']['tds'] = $tds_data;
    }
    
    // Get turbidity data
    if ($sensor_type === 'all' || $sensor_type === 'turbidity') {
        $turbidity_sql = "SELECT 
            t.id,
            t.ntu_value,
            t.analog_value,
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
        WHERE t.reading_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
        
        $params = [$hours];
        $types = "i";
        
        if ($location_id) {
            $turbidity_sql .= " AND t.location_id = ?";
            $params[] = $location_id;
            $types .= "i";
        }
        
        if ($device_id) {
            $turbidity_sql .= " AND t.device_id = ?";
            $params[] = $device_id;
            $types .= "s";
        }
        
        $turbidity_sql .= " ORDER BY t.reading_time DESC LIMIT ?";
        $params[] = $limit;
        $types .= "i";
        
        $stmt = $conn->prepare($turbidity_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $turbidity_data = [];
        while ($row = $result->fetch_assoc()) {
            $turbidity_data[] = $row;
        }
        $stmt->close();
        
        $response['data']['turbidity'] = $turbidity_data;
    }
    
    // Get sensor devices
    $devices_sql = "SELECT 
        d.id,
        d.device_id,
        d.device_name,
        d.device_type,
        d.status,
        d.last_seen,
        d.location_id,
        m.address as location_name
    FROM sensor_devices d
    LEFT JOIN markers m ON d.location_id = m.id
    ORDER BY d.device_name";
    
    $stmt = $conn->prepare($devices_sql);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $devices = [];
    while ($row = $result->fetch_assoc()) {
        $devices[] = $row;
    }
    $stmt->close();
    
    $response['data']['devices'] = $devices;
    
    // Get recent alerts
    $alerts_sql = "SELECT 
        a.id,
        a.device_id,
        a.alert_type,
        a.alert_level,
        a.message,
        a.sensor_value,
        a.threshold_value,
        a.is_resolved,
        a.created_at,
        a.location_id,
        m.address as location_name
    FROM sensor_alerts a
    LEFT JOIN markers m ON a.location_id = m.id
    WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
    ORDER BY a.created_at DESC
    LIMIT 50";
    
    $stmt = $conn->prepare($alerts_sql);
    $stmt->bind_param("i", $hours);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $alerts = [];
    while ($row = $result->fetch_assoc()) {
        $alerts[] = $row;
    }
    $stmt->close();
    
    $response['data']['alerts'] = $alerts;
    
    // Get summary statistics
    $summary_sql = "SELECT 
        (SELECT COUNT(*) FROM tds_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)) as tds_count,
        (SELECT COUNT(*) FROM turbidity_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)) as turbidity_count,
        (SELECT COUNT(*) FROM sensor_devices WHERE status = 'active') as active_devices,
        (SELECT COUNT(*) FROM sensor_alerts WHERE is_resolved = FALSE AND created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)) as active_alerts";
    
    $stmt = $conn->prepare($summary_sql);
    $stmt->bind_param("iii", $hours, $hours, $hours);
    $stmt->execute();
    $result = $stmt->get_result();
    $summary = $result->fetch_assoc();
    $stmt->close();
    
    $response['data']['summary'] = $summary;
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Database error: ' . $e->getMessage();
    http_response_code(500);
}

echo json_encode($response);
$conn->close();
?>

