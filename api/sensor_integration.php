<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

include '../db.php';
session_start();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'get_live_sensor_data':
            getLiveSensorData($conn);
            break;
        case 'get_predictive_data':
            getPredictiveData($conn, $input);
            break;
        case 'submit_field_reading':
            submitFieldReading($conn, $input);
            break;
        case 'sync_sensor_data':
            syncSensorData($conn);
            break;
        case 'get_water_quality_history':
            getWaterQualityHistory($conn, $input);
            break;
        case 'get_client_locations':
            getClientLocations($conn);
            break;
        case 'get_device_status':
            getDeviceStatus($conn);
            break;
        default:
            throw new Exception("Invalid action specified");
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function getLiveSensorData($conn) {
    // Get latest sensor readings from existing tables
    $tds_query = "SELECT tds_value, analog_value, voltage, reading_time FROM tds_readings ORDER BY reading_time DESC LIMIT 1";
    $turbidity_query = "SELECT ntu_value, analog_value, voltage, reading_time FROM turbidity_readings ORDER BY reading_time DESC LIMIT 1";
    
    $tds_result = $conn->query($tds_query);
    $turbidity_result = $conn->query($turbidity_query);
    
    $tds_data = $tds_result->fetch_assoc();
    $turbidity_data = $turbidity_result->fetch_assoc();
    
    // Get recent readings for trends
    $recent_tds = $conn->query("SELECT tds_value, reading_time FROM tds_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR) ORDER BY reading_time ASC");
    $recent_turbidity = $conn->query("SELECT ntu_value, reading_time FROM turbidity_readings WHERE reading_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR) ORDER BY reading_time ASC");
    
    $tds_trend = [];
    $turbidity_trend = [];
    
    while ($row = $recent_tds->fetch_assoc()) {
        $tds_trend[] = [
            'value' => $row['tds_value'],
            'time' => $row['reading_time']
        ];
    }
    
    while ($row = $recent_turbidity->fetch_assoc()) {
        $turbidity_trend[] = [
            'value' => $row['ntu_value'],
            'time' => $row['reading_time']
        ];
    }
    
    // Calculate water quality status
    $current_tds = $tds_data['tds_value'] ?? 0;
    $current_turbidity = $turbidity_data['ntu_value'] ?? 0;
    $status = determineWaterQualityStatus($current_tds, $current_turbidity, 7.0); // Default pH
    
    echo json_encode([
        'success' => true,
        'data' => [
            'tds' => [
                'current' => $current_tds,
                'analog_value' => $tds_data['analog_value'] ?? 0,
                'voltage' => $tds_data['voltage'] ?? 0,
                'last_reading' => $tds_data['reading_time'] ?? null,
                'trend' => $tds_trend
            ],
            'turbidity' => [
                'current' => $current_turbidity,
                'analog_value' => $turbidity_data['analog_value'] ?? 0,
                'voltage' => $turbidity_data['voltage'] ?? 0,
                'last_reading' => $turbidity_data['reading_time'] ?? null,
                'trend' => $turbidity_trend
            ],
            'water_quality' => [
                'status' => $status,
                'last_updated' => max($tds_data['reading_time'] ?? '', $turbidity_data['reading_time'] ?? ''),
                'recommendations' => getQualityRecommendations($current_tds, $current_turbidity, $status)
            ]
        ]
    ]);
}

function getPredictiveData($conn, $input) {
    $horizon_hours = (int)($input['horizon_hours'] ?? 6);
    
    // Get current sensor data
    $tds_query = "SELECT tds_value FROM tds_readings ORDER BY reading_time DESC LIMIT 1";
    $turbidity_query = "SELECT ntu_value FROM turbidity_readings ORDER BY reading_time DESC LIMIT 1";
    
    $tds_result = $conn->query($tds_query);
    $turbidity_result = $conn->query($turbidity_query);
    
    $current_tds = $tds_result->fetch_assoc()['tds_value'] ?? 415.4;
    $current_turbidity = $turbidity_result->fetch_assoc()['ntu_value'] ?? 2.96;
    
    // Try to call the AI prediction service
    $prediction_result = callAIPredictionService($current_tds, $current_turbidity, $horizon_hours);
    
    if ($prediction_result) {
        echo json_encode([
            'success' => true,
            'data' => $prediction_result
        ]);
    } else {
        // Fallback to simple prediction
        $simple_prediction = generateSimplePrediction($current_tds, $current_turbidity, $horizon_hours);
        echo json_encode([
            'success' => true,
            'data' => $simple_prediction
        ]);
    }
}

function submitFieldReading($conn, $input) {
    // Check if user is a field worker
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_worker') {
        throw new Exception("Unauthorized access. Field worker authentication required.");
    }

    $field_worker_id = $_SESSION['user_id'];
    
    // Validate required fields
    $required_fields = ['client_id', 'location', 'tds_value', 'turbidity_value', 'ph_value'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            throw new Exception("Field '$field' is required");
        }
    }

    // Determine water quality status
    $status = determineWaterQualityStatus($input['tds_value'], $input['turbidity_value'], $input['ph_value']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert into water_quality table
        $stmt = $conn->prepare("
            INSERT INTO water_quality 
            (client_id, field_worker_id, location, tds_value, turbidity_value, ph_value, temperature, status, remarks, recorded_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param("iisddddss", 
            $input['client_id'],
            $field_worker_id,
            $input['location'],
            $input['tds_value'],
            $input['turbidity_value'],
            $input['ph_value'],
            $input['temperature'] ?? null,
            $status,
            $input['remarks'] ?? null
        );
        
        $stmt->execute();
        $water_quality_id = $conn->insert_id;
        $stmt->close();
        
        // Also insert into existing sensor_data table for compatibility
        $sensor_stmt = $conn->prepare("
            INSERT INTO sensor_data 
            (location_id, tds_level, turbidity, ph_level, temperature, recorded_datetime) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        // Get location_id from clients table
        $location_stmt = $conn->prepare("SELECT location_id FROM clients WHERE client_id = ?");
        $location_stmt->bind_param("i", $input['client_id']);
        $location_stmt->execute();
        $location_result = $location_stmt->get_result();
        $location_id = $location_result->fetch_assoc()['location_id'] ?? 1;
        $location_stmt->close();
        
        $sensor_stmt->bind_param("idddd", 
            $location_id,
            $input['tds_value'],
            $input['turbidity_value'],
            $input['ph_value'],
            $input['temperature'] ?? null
        );
        $sensor_stmt->execute();
        $sensor_stmt->close();
        
        // Create notification for admin
        $notification_message = "New water quality test submitted by field worker for location: " . $input['location'];
        
        $notif_stmt = $conn->prepare("
            INSERT INTO water_quality_notifications 
            (client_id, water_quality_id, notification_type, message, sent_via) 
            VALUES (?, ?, 'new_test', ?, 'in_app')
        ");
        
        $notif_stmt->bind_param("iis", $input['client_id'], $water_quality_id, $notification_message);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Water quality reading submitted successfully',
            'data' => [
                'water_quality_id' => $water_quality_id,
                'status' => $status,
                'notification_sent' => true
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function syncSensorData($conn) {
    // Sync data from existing sensor tables to water_quality table
    $query = "
        SELECT 
            sd.data_id,
            sd.location_id,
            l.location_name,
            sd.tds_level,
            sd.turbidity,
            sd.ph_level,
            sd.temperature,
            sd.recorded_datetime
        FROM sensor_data sd
        LEFT JOIN location l ON sd.location_id = l.location_id
        WHERE sd.data_id NOT IN (
            SELECT DISTINCT sensor_data_id 
            FROM water_quality 
            WHERE sensor_data_id IS NOT NULL
        )
        ORDER BY sd.recorded_datetime DESC
        LIMIT 50
    ";

    $result = $conn->query($query);
    $synced_count = 0;

    while ($row = $result->fetch_assoc()) {
        // Find client for this location
        $client_query = "SELECT client_id FROM clients WHERE location_id = ? LIMIT 1";
        $client_stmt = $conn->prepare($client_query);
        $client_stmt->bind_param("i", $row['location_id']);
        $client_stmt->execute();
        $client_result = $client_stmt->get_result();
        
        if ($client_result->num_rows > 0) {
            $client_id = $client_result->fetch_assoc()['client_id'];
            $status = determineWaterQualityStatus($row['tds_level'], $row['turbidity'], $row['ph_level']);
            
            // Insert into water_quality table
            $insert_stmt = $conn->prepare("
                INSERT INTO water_quality 
                (client_id, location, tds_value, turbidity_value, ph_value, temperature, status, sensor_data_id, recorded_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insert_stmt->bind_param("isddddds", 
                $client_id,
                $row['location_name'],
                $row['tds_level'],
                $row['turbidity'],
                $row['ph_level'],
                $row['temperature'],
                $status,
                $row['data_id']
            );
            
            $insert_stmt->execute();
            $insert_stmt->close();
            $synced_count++;
        }
        
        $client_stmt->close();
    }

    echo json_encode([
        'success' => true,
        'message' => "Synced $synced_count sensor records to water quality table"
    ]);
}

function getWaterQualityHistory($conn, $input) {
    $client_id = $input['client_id'] ?? null;
    $location = $input['location'] ?? null;
    $limit = (int)($input['limit'] ?? 20);

    $where_conditions = [];
    $params = [];
    $param_types = "";

    if ($client_id) {
        $where_conditions[] = "wq.client_id = ?";
        $params[] = $client_id;
        $param_types .= "i";
    }

    if ($location) {
        $where_conditions[] = "wq.location LIKE ?";
        $params[] = "%$location%";
        $param_types .= "s";
    }

    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

    $query = "
        SELECT 
            wq.id,
            wq.client_id,
            c.client_name,
            wq.field_worker_id,
            u.name as field_worker_name,
            wq.location,
            wq.tds_value,
            wq.turbidity_value,
            wq.ph_value,
            wq.temperature,
            wq.status,
            wq.remarks,
            wq.admin_remarks,
            wq.verified_by,
            admin.name as verified_by_name,
            wq.verified_at,
            wq.recorded_at
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users u ON wq.field_worker_id = u.id
        LEFT JOIN users admin ON wq.verified_by = admin.id
        $where_clause
        ORDER BY wq.recorded_at DESC
        LIMIT ?
    ";

    $params[] = $limit;
    $param_types .= "i";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
}

function getClientLocations($conn) {
    $query = "
        SELECT 
            c.client_id,
            c.client_name,
            c.email,
            l.location_id,
            l.location_name,
            l.address,
            l.lat,
            l.lng
        FROM clients c
        LEFT JOIN location l ON c.location_id = l.location_id
        ORDER BY c.client_name ASC
    ";

    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
}

function getDeviceStatus($conn) {
    // Check latest readings to determine device status
    $tds_query = "SELECT reading_time FROM tds_readings ORDER BY reading_time DESC LIMIT 1";
    $turbidity_query = "SELECT reading_time FROM turbidity_readings ORDER BY reading_time DESC LIMIT 1";
    
    $tds_result = $conn->query($tds_query);
    $turbidity_result = $conn->query($turbidity_query);
    
    $tds_last = $tds_result->fetch_assoc();
    $turbidity_last = $turbidity_result->fetch_assoc();
    
    $now = new DateTime();
    $tds_status = 'offline';
    $turbidity_status = 'offline';
    
    if ($tds_last) {
        $tds_time = new DateTime($tds_last['reading_time']);
        $diff = $now->diff($tds_time);
        $tds_status = ($diff->i < 5) ? 'online' : 'offline';
    }
    
    if ($turbidity_last) {
        $turbidity_time = new DateTime($turbidity_last['reading_time']);
        $diff = $now->diff($turbidity_time);
        $turbidity_status = ($diff->i < 5) ? 'online' : 'offline';
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'tds_sensor' => [
                'status' => $tds_status,
                'last_reading' => $tds_last['reading_time'] ?? null
            ],
            'turbidity_sensor' => [
                'status' => $turbidity_status,
                'last_reading' => $turbidity_last['reading_time'] ?? null
            ],
            'overall_status' => ($tds_status === 'online' || $turbidity_status === 'online') ? 'online' : 'offline'
        ]
    ]);
}

function callAIPredictionService($tds, $turbidity, $horizon_hours) {
    // Try to call the local prediction service
    $prediction_url = "http://localhost/sanitary/sensor/predict_water_quality_online.php?horizon=$horizon_hours";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $prediction_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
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

function generateSimplePrediction($current_tds, $current_turbidity, $horizon_hours) {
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

function determineWaterQualityStatus($tds, $turbidity, $ph) {
    // WHO standards for water quality
    if ($tds > 1200 || $turbidity > 25 || $ph < 6.0 || $ph > 9.0) {
        return 'Unsafe';
    } elseif ($tds > 900 || $turbidity > 10 || $ph < 6.5 || $ph > 8.5) {
        return 'Unsafe';
    } else {
        return 'Safe';
    }
}

function getQualityRecommendations($tds, $turbidity, $status) {
    $recommendations = [];
    
    if ($status === 'Unsafe') {
        $recommendations[] = "Water quality is unsafe. Immediate action required.";
        if ($tds > 900) {
            $recommendations[] = "TDS levels are elevated. Consider water treatment.";
        }
        if ($turbidity > 10) {
            $recommendations[] = "High turbidity detected. Filtration may be needed.";
        }
    } else {
        $recommendations[] = "Water quality is within acceptable limits.";
        if ($tds > 600) {
            $recommendations[] = "TDS levels are moderate. Monitor regularly.";
        }
        if ($turbidity > 5) {
            $recommendations[] = "Turbidity levels are elevated. Continue monitoring.";
        }
    }
    
    return $recommendations;
}

$conn->close();
?>


