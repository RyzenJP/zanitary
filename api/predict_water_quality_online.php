<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Get request parameters
$horizon_hours = isset($_GET['horizon']) ? intval($_GET['horizon']) : 6;

// Validate horizon hours
if ($horizon_hours < 1 || $horizon_hours > 168) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid horizon hours. Must be between 1 and 168.'
    ]);
    exit;
}

try {
    // Get current sensor data from database
    require_once(__DIR__ . '/../db.php');
    
    $latest_tds_query = "SELECT tds_value, analog_value, voltage, reading_time FROM tds_readings WHERE tds_value > 0 ORDER BY reading_time DESC LIMIT 1";
    $latest_turbidity_query = "SELECT ntu_value, analog_value, voltage, reading_time FROM turbidity_readings WHERE ntu_value > 0 ORDER BY reading_time DESC LIMIT 1";

    $tds_result = $conn->query($latest_tds_query);
    $turbidity_result = $conn->query($latest_turbidity_query);

    $latest_tds = $tds_result->fetch_assoc();
    $latest_turbidity = $turbidity_result->fetch_assoc();

    if ($latest_tds && $latest_turbidity) {
        // Use real data from database
        $current_tds = floatval($latest_tds['tds_value']);
        $current_turbidity = floatval($latest_turbidity['ntu_value']);
        
        // Call ML server
        $ml_server_url = getenv('ML_SERVER_URL') ?: 'http://localhost:5000/predict';
        $prediction_result = call_ml_server($ml_server_url, $current_tds, $current_turbidity, $horizon_hours);
        
        if ($prediction_result) {
            // Use ML server response
            echo json_encode($prediction_result, JSON_PRETTY_PRINT);
            exit;
        } else {
            // Fallback to local prediction
            $prediction_result = generate_local_prediction($current_tds, $current_turbidity, $horizon_hours);
        }
        
    } else {
        // Fallback to demo data if no real data available
        $current_tds = 415.4 + rand(-20, 20);
        $current_turbidity = 2.96 + (rand(-10, 10) / 10);
        
        $prediction_result = generate_local_prediction($current_tds, $current_turbidity, $horizon_hours);
    }
    
    // Add API metadata
    $prediction_result['api_info'] = [
        'endpoint' => 'predict_water_quality_online',
        'php_version' => PHP_VERSION,
        'server_time' => date('Y-m-d H:i:s'),
        'request_params' => [
            'horizon_hours' => $horizon_hours
        ],
        'ml_server_status' => $prediction_result ? 'connected' : 'fallback'
    ];
    
    echo json_encode($prediction_result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Prediction service error: ' . $e->getMessage(),
        'timestamp' => date('c')
    ]);
}

function call_ml_server($ml_server_url, $current_tds, $current_turbidity, $horizon_hours) {
    $data = [
        'current_tds' => $current_tds,
        'current_turbidity' => $current_turbidity,
        'horizon_hours' => $horizon_hours
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $ml_server_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-API-Key: ' . (getenv('ML_API_KEY') ?: 'default-key')
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200 && $response) {
        $result = json_decode($response, true);
        if ($result && $result['status'] === 'success') {
            return $result;
        }
    }
    
    return false;
}

function generate_local_prediction($current_tds, $current_turbidity, $horizon_hours) {
    // Simple trend-based prediction as fallback
    $tds_trend = 1 + (rand(-2, 5) / 100);
    $turbidity_trend = 1 + (rand(-3, 8) / 100);
    
    $predicted_tds = $current_tds * $tds_trend;
    $predicted_turbidity = $current_turbidity * $turbidity_trend;
    
    // Ensure realistic bounds
    $predicted_tds = max(50, min(1500, $predicted_tds));
    $predicted_turbidity = max(0.1, min(100, $predicted_turbidity));
    
    // Calculate confidence intervals
    $tds_confidence_lower = $predicted_tds * 0.95;
    $tds_confidence_upper = $predicted_tds * 1.05;
    $turb_confidence_lower = $predicted_turbidity * 0.90;
    $turb_confidence_upper = $predicted_turbidity * 1.10;
    
    // Determine quality
    $quality_score = 100;
    if ($predicted_tds > 1200 || $predicted_turbidity > 25) $quality_score -= 40;
    elseif ($predicted_tds > 900 || $predicted_turbidity > 10) $quality_score -= 25;
    elseif ($predicted_tds > 600 || $predicted_turbidity > 5) $quality_score -= 15;
    elseif ($predicted_tds > 300 || $predicted_turbidity > 1) $quality_score -= 5;
    
    $predicted_quality = 'Excellent';
    if ($quality_score < 60) $predicted_quality = 'Poor';
    elseif ($quality_score < 75) $predicted_quality = 'Fair';
    elseif ($quality_score < 90) $predicted_quality = 'Good';
    
    // Generate alerts
    $alerts = [];
    if ($predicted_tds > 1200 || $predicted_turbidity > 25) {
        $alerts[] = [
            'type' => 'critical',
            'message' => "High contamination risk predicted in next {$horizon_hours} hours",
            'category' => 'quality'
        ];
    } elseif ($predicted_tds > 900 || $predicted_turbidity > 10) {
        $alerts[] = [
            'type' => 'warning',
            'message' => "Moderate contamination risk predicted in next {$horizon_hours} hours",
            'category' => 'quality'
        ];
    }
    
    return [
        'status' => 'success',
        'timestamp' => date('c'),
        'data_source' => 'fallback',
        'predictions' => [
            'tds' => [
                'current' => round($current_tds, 1),
                'predicted' => round($predicted_tds, 1),
                'confidence_lower' => round($tds_confidence_lower, 1),
                'confidence_upper' => round($tds_confidence_upper, 1),
                'horizon_hours' => $horizon_hours,
                'trend' => $predicted_tds > $current_tds ? 'increasing' : ($predicted_tds < $current_tds ? 'decreasing' : 'stable')
            ],
            'turbidity' => [
                'current' => round($current_turbidity, 1),
                'predicted' => round($predicted_turbidity, 1),
                'confidence_lower' => round($turb_confidence_lower, 1),
                'confidence_upper' => round($turb_confidence_upper, 1),
                'horizon_hours' => $horizon_hours,
                'trend' => $predicted_turbidity > $current_turbidity ? 'increasing' : ($predicted_turbidity < $current_turbidity ? 'decreasing' : 'stable')
            ],
            'quality_risk' => [
                'predicted_quality' => $predicted_quality,
                'confidence' => 0.70,
                'risk_score' => round(100 - $quality_score, 1)
            ]
        ],
        'alerts' => $alerts
    ];
}
?>

