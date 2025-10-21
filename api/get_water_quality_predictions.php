<?php
// API endpoint for water quality predictions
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
$horizon_hours = isset($_GET['horizon']) ? intval($_GET['horizon']) : 6;
$location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : null;

// Validate horizon hours
if ($horizon_hours < 1 || $horizon_hours > 168) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid horizon hours. Must be between 1 and 168.'
    ]);
    exit();
}

try {
    // Get latest sensor data
    $latest_tds_query = "SELECT tds_value, analog_value, voltage, reading_time FROM tds_readings WHERE tds_value > 0";
    $latest_turbidity_query = "SELECT ntu_value, analog_value, voltage, reading_time FROM turbidity_readings WHERE ntu_value > 0";
    
    if ($location_id) {
        $latest_tds_query .= " AND location_id = ?";
        $latest_turbidity_query .= " AND location_id = ?";
    }
    
    $latest_tds_query .= " ORDER BY reading_time DESC LIMIT 1";
    $latest_turbidity_query .= " ORDER BY reading_time DESC LIMIT 1";
    
    $tds_result = $conn->prepare($latest_tds_query);
    $turbidity_result = $conn->prepare($latest_turbidity_query);
    
    if ($location_id) {
        $tds_result->bind_param("i", $location_id);
        $turbidity_result->bind_param("i", $location_id);
    }
    
    $tds_result->execute();
    $turbidity_result->execute();
    
    $latest_tds = $tds_result->get_result()->fetch_assoc();
    $latest_turbidity = $turbidity_result->get_result()->fetch_assoc();
    
    if ($latest_tds && $latest_turbidity) {
        // Use real data from database
        $current_tds = floatval($latest_tds['tds_value']);
        $current_turbidity = floatval($latest_turbidity['ntu_value']);
        
        // Generate prediction (simplified version)
        $prediction = generateWaterQualityPrediction($current_tds, $current_turbidity, $horizon_hours);
        
        echo json_encode([
            'success' => true,
            'data' => $prediction,
            'current_values' => [
                'tds' => $current_tds,
                'turbidity' => $current_turbidity,
                'timestamp' => $latest_tds['reading_time']
            ]
        ]);
    } else {
        // No data available
        echo json_encode([
            'success' => false,
            'message' => 'No sensor data available for prediction'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error generating water quality prediction: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error generating prediction: ' . $e->getMessage()
    ]);
}

function generateWaterQualityPrediction($current_tds, $current_turbidity, $horizon_hours) {
    // Simplified prediction algorithm
    // In a real implementation, this would use machine learning models
    
    $predictions = [];
    $current_time = time();
    
    for ($i = 1; $i <= $horizon_hours; $i++) {
        $future_time = $current_time + ($i * 3600); // Add hours in seconds
        
        // Simple trend-based prediction (this is just an example)
        $tds_trend = 0.1; // Slight increase per hour
        $turbidity_trend = 0.05; // Slight increase per hour
        
        $predicted_tds = $current_tds + ($tds_trend * $i);
        $predicted_turbidity = $current_turbidity + ($turbidity_trend * $i);
        
        // Add some randomness to make it more realistic
        $tds_noise = (rand(-100, 100) / 1000) * $current_tds;
        $turbidity_noise = (rand(-50, 50) / 1000) * $current_turbidity;
        
        $predicted_tds += $tds_noise;
        $predicted_turbidity += $turbidity_noise;
        
        // Ensure values are positive
        $predicted_tds = max(0, $predicted_tds);
        $predicted_turbidity = max(0, $predicted_turbidity);
        
        // Determine water quality
        $water_quality = 'good';
        if ($predicted_turbidity > 50 || $predicted_tds > 1000) {
            $water_quality = 'bad';
        } elseif ($predicted_turbidity > 1 || $predicted_tds > 500) {
            $water_quality = 'warning';
        }
        
        $predictions[] = [
            'timestamp' => date('Y-m-d H:i:s', $future_time),
            'tds' => round($predicted_tds, 2),
            'turbidity' => round($predicted_turbidity, 2),
            'water_quality' => $water_quality,
            'hours_ahead' => $i
        ];
    }
    
    return [
        'predictions' => $predictions,
        'horizon_hours' => $horizon_hours,
        'generated_at' => date('Y-m-d H:i:s'),
        'model_version' => '1.0.0'
    ];
}

$conn->close();
?>

