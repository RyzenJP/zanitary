<?php
// Integrated sensor receiver for sanitary system
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Use main database connection
include 'db.php';

// Get request data (works with both GET and POST)
$request_data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content_type = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
    
    if (strpos($content_type, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        $request_data = json_decode($json, true);
    } else if (strpos($content_type, 'application/x-www-form-urlencoded') !== false) {
        parse_str(file_get_contents("php://input"), $request_data);
    } else {
        $request_data = $_POST;
    }
} else {
    $request_data = $_GET;
}

// Log received data for debugging
file_put_contents('logs/sensor_log.txt', date('Y-m-d H:i:s') . " - " . print_r($request_data, true) . "\n", FILE_APPEND);

// Check for required parameters
$required_params = ['device_id'];
$missing_params = [];

foreach ($required_params as $param) {
    if (!isset($request_data[$param]) || $request_data[$param] === '') {
        $missing_params[] = $param;
    }
}

if (!empty($missing_params)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required parameters: ' . implode(', ', $missing_params),
        'received_data' => $request_data
    ]);
    exit();
}

$device_id = $conn->real_escape_string($request_data['device_id']);

// Update device last seen
$update_device_sql = "UPDATE sensor_devices SET last_seen = NOW() WHERE device_id = ?";
$stmt_device = $conn->prepare($update_device_sql);
if ($stmt_device) {
    $stmt_device->bind_param("s", $device_id);
    $stmt_device->execute();
    $stmt_device->close();
}

// Check if we have TDS data
if (isset($request_data['tds_value'])) {
    // Prepare TDS data
    $tds_value = floatval($request_data['tds_value']);
    $analog_value = intval($request_data['analog_value']);
    $voltage = floatval($request_data['voltage']);
    $location_id = isset($request_data['location_id']) ? intval($request_data['location_id']) : null;
    
    // Insert into TDS table
    $sql = "INSERT INTO tds_readings (tds_value, analog_value, voltage, device_id, location_id, reading_time) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Prepare failed for TDS: ' . $conn->error
        ]);
        exit();
    }
    
    $stmt->bind_param("didis", $tds_value, $analog_value, $voltage, $device_id, $location_id);
    
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Execute failed for TDS: ' . $stmt->error
        ]);
        $stmt->close();
        exit();
    }
    
    $stmt->close();
    
    // Check for TDS alerts
    checkTDSAlerts($tds_value, $device_id, $location_id);
}

// Check if we have turbidity data
if (isset($request_data['turbidity'])) {
    // Prepare turbidity data
    $ntu_value = floatval($request_data['turbidity']);
    $turbidity_analog = isset($request_data['turbidity_raw_adc']) ? intval($request_data['turbidity_raw_adc']) : 0;
    $turbidity_voltage = isset($request_data['turbidity_sensor_voltage']) ? floatval($request_data['turbidity_sensor_voltage']) : 0;
    $vout_esp32 = isset($request_data['turbidity_vout_esp32']) ? floatval($request_data['turbidity_vout_esp32']) : 0;
    $location_id = isset($request_data['location_id']) ? intval($request_data['location_id']) : null;
    
    // Determine water quality based on NTU value
    $water_quality = 'bad'; // default
    if ($ntu_value <= 1.0) {
        $water_quality = 'good';
    } else if ($ntu_value > 1.0 && $ntu_value <= 50.0) {
        $water_quality = 'warning';
    }

    // Insert into turbidity table
    $sql = "INSERT INTO turbidity_readings (ntu_value, analog_value, voltage, raw_adc, vout_esp32, sensor_voltage, water_quality, device_id, location_id, reading_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Prepare failed for turbidity: ' . $conn->error
        ]);
        exit();
    }
    
    $stmt->bind_param("dddddssis", $ntu_value, $turbidity_analog, $turbidity_voltage, $turbidity_analog, $vout_esp32, $turbidity_voltage, $water_quality, $device_id, $location_id);
    
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Execute failed for turbidity: ' . $stmt->error
        ]);
        $stmt->close();
        exit();
    }
    
    $stmt->close();
    
    // Check for turbidity alerts
    checkTurbidityAlerts($ntu_value, $device_id, $location_id);
}

// If we reached here, both inserts were successful
echo json_encode([
    'status' => 'success',
    'message' => 'Data saved successfully',
    'data' => [
        'device_id' => $device_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]
]);

// Function to check TDS alerts
function checkTDSAlerts($tds_value, $device_id, $location_id) {
    global $conn;
    
    // TDS thresholds (in ppm)
    $tds_high_threshold = 1000; // High TDS alert
    $tds_low_threshold = 50;    // Low TDS alert
    
    $alert_type = null;
    $alert_level = 'warning';
    $message = '';
    $threshold_value = null;
    
    if ($tds_value > $tds_high_threshold) {
        $alert_type = 'tds_high';
        $alert_level = 'critical';
        $message = "High TDS detected: {$tds_value} ppm (threshold: {$tds_high_threshold} ppm)";
        $threshold_value = $tds_high_threshold;
    } elseif ($tds_value < $tds_low_threshold) {
        $alert_type = 'tds_low';
        $alert_level = 'warning';
        $message = "Low TDS detected: {$tds_value} ppm (threshold: {$tds_low_threshold} ppm)";
        $threshold_value = $tds_low_threshold;
    }
    
    if ($alert_type) {
        createAlert($device_id, $location_id, $alert_type, $alert_level, $message, $tds_value, $threshold_value);
    }
}

// Function to check turbidity alerts
function checkTurbidityAlerts($ntu_value, $device_id, $location_id) {
    global $conn;
    
    // Turbidity thresholds (in NTU)
    $turbidity_high_threshold = 50; // High turbidity alert
    $turbidity_low_threshold = 1;   // Low turbidity alert
    
    $alert_type = null;
    $alert_level = 'warning';
    $message = '';
    $threshold_value = null;
    
    if ($ntu_value > $turbidity_high_threshold) {
        $alert_type = 'turbidity_high';
        $alert_level = 'critical';
        $message = "High turbidity detected: {$ntu_value} NTU (threshold: {$turbidity_high_threshold} NTU)";
        $threshold_value = $turbidity_high_threshold;
    } elseif ($ntu_value < $turbidity_low_threshold) {
        $alert_type = 'turbidity_low';
        $alert_level = 'info';
        $message = "Low turbidity detected: {$ntu_value} NTU (threshold: {$turbidity_low_threshold} NTU)";
        $threshold_value = $turbidity_low_threshold;
    }
    
    if ($alert_type) {
        createAlert($device_id, $location_id, $alert_type, $alert_level, $message, $ntu_value, $threshold_value);
    }
}

// Function to create alerts
function createAlert($device_id, $location_id, $alert_type, $alert_level, $message, $sensor_value, $threshold_value) {
    global $conn;
    
    $sql = "INSERT INTO sensor_alerts (device_id, location_id, alert_type, alert_level, message, sensor_value, threshold_value) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("sisssdd", $device_id, $location_id, $alert_type, $alert_level, $message, $sensor_value, $threshold_value);
        $stmt->execute();
        $stmt->close();
    }
}

$conn->close();
?>

