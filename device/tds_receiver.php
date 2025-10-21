<?php
header('Content-Type: application/json');

// Database configuration
$servername = "localhost";
$username = "u520834156_userBCWaters25";
$password = "^u4ctM3J8!w";
$dbname = "u520834156_DBBagoWaters25";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Get request data (works with both GET and POST)
$request_data = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

// Get and validate parameters
$required_params = ['tds_value', 'analog_value', 'voltage'];
$missing_params = [];

foreach ($required_params as $param) {
    if (!isset($request_data[$param]) || $request_data[$param] === '') {
        $missing_params[] = $param;
    }
}

if (!empty($missing_params)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing parameters: ' . implode(', ', $missing_params),
        'received_data' => $request_data,
        'request_method' => $_SERVER['REQUEST_METHOD']
    ]);
    exit;
}

// Prepare data
$tds_value = floatval($request_data['tds_value']);
$analog_value = intval($request_data['analog_value']);
$voltage = floatval($request_data['voltage']);
$temperature = isset($request_data['temperature']) ? floatval($request_data['temperature']) : null;

// Prepare and execute SQL
$stmt = $conn->prepare("INSERT INTO tds_readings (tds_value, analog_value, voltage, temperature, reading_time) VALUES (?, ?, ?, ?, NOW())");
if (!$stmt) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Prepare failed: ' . $conn->error
    ]);
    exit;
}

$stmt->bind_param("didd", $tds_value, $analog_value, $voltage, $temperature);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Data saved successfully',
        'data' => [
            'tds_value' => $tds_value,
            'analog_value' => $analog_value,
            'voltage' => $voltage,
            'temperature' => $temperature
        ]
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Execute failed: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>