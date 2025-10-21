<?php
/**
 * TDS and Turbidity Data Receiver
 * Receives sensor data from ESP32 devices and stores in database
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

try {
    // Include database connection
    include_once __DIR__ . '/../../db.php';
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Get POST data
    $tds_value = isset($_POST['tds_value']) ? floatval($_POST['tds_value']) : null;
    $analog_value = isset($_POST['analog_value']) ? intval($_POST['analog_value']) : null;
    $voltage = isset($_POST['voltage']) ? floatval($_POST['voltage']) : null;
    $turbidity = isset($_POST['turbidity']) ? floatval($_POST['turbidity']) : null;
    $turbidity_raw_adc = isset($_POST['turbidity_raw_adc']) ? intval($_POST['turbidity_raw_adc']) : null;
    $turbidity_vout_esp32 = isset($_POST['turbidity_vout_esp32']) ? floatval($_POST['turbidity_vout_esp32']) : null;
    $turbidity_sensor_voltage = isset($_POST['turbidity_sensor_voltage']) ? floatval($_POST['turbidity_sensor_voltage']) : null;
    $device_id = isset($_POST['device_id']) ? trim($_POST['device_id']) : 'SENSOR_001';
    
    // Validate required data
    if ($tds_value === null || $analog_value === null || $voltage === null) {
        throw new Exception('Missing required TDS data');
    }
    
    // Insert TDS data
    $tds_stmt = $conn->prepare("INSERT INTO tds_readings (device_id, tds_value, analog_value, voltage, reading_time) VALUES (?, ?, ?, ?, NOW())");
    $tds_stmt->bind_param("sdid", $device_id, $tds_value, $analog_value, $voltage);
    
    if (!$tds_stmt->execute()) {
        throw new Exception('Failed to insert TDS data: ' . $tds_stmt->error);
    }
    
    $tds_id = $conn->insert_id;
    
    // Insert turbidity data if available
    $turbidity_id = null;
    if ($turbidity !== null && $turbidity_raw_adc !== null && $turbidity_sensor_voltage !== null) {
        $turbidity_stmt = $conn->prepare("INSERT INTO turbidity_readings (device_id, ntu_value, analog_value, sensor_voltage, reading_time) VALUES (?, ?, ?, ?, NOW())");
        $turbidity_stmt->bind_param("sdid", $device_id, $turbidity, $turbidity_raw_adc, $turbidity_sensor_voltage);
        
        if (!$turbidity_stmt->execute()) {
            throw new Exception('Failed to insert turbidity data: ' . $turbidity_stmt->error);
        }
        
        $turbidity_id = $conn->insert_id;
    }
    
    // Log the received data
    error_log("Sensor data received - Device: $device_id, TDS: $tds_value, Turbidity: $turbidity");
    
    // Return success response
    echo json_encode([
        'status' => 'success',
        'message' => 'Data received successfully',
        'tds_id' => $tds_id,
        'turbidity_id' => $turbidity_id,
        'device_id' => $device_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    // Log the error
    error_log("TDS Receiver Error: " . $e->getMessage());
}

$conn->close();
?>




