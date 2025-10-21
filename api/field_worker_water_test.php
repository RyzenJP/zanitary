<?php
header('Content-Type: application/json');
include '../db.php';

// Start session to get user info
session_start();

try {
    // Check if user is logged in and is a field worker
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_worker') {
        throw new Exception("Unauthorized access. Field worker authentication required.");
    }

    $worker_id = $_SESSION['user_id'];
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'submit_test':
            submitWaterTest($conn, $worker_id, $input);
            break;
        case 'get_tests':
            getWaterTests($conn, $worker_id, $input);
            break;
        case 'get_sensor_data':
            getSensorData($conn, $worker_id, $input);
            break;
        case 'get_water_sources':
            getWaterSources($conn, $worker_id);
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

function submitWaterTest($conn, $worker_id, $input) {
    // Validate required fields
    $required_fields = ['location_id', 'ph_level', 'tds_level', 'turbidity', 'temperature'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            throw new Exception("Field '$field' is required");
        }
    }

    // Sanitize and validate input
    $location_id = (int)$input['location_id'];
    $ph_level = (float)$input['ph_level'];
    $tds_level = (float)$input['tds_level'];
    $turbidity = (float)$input['turbidity'];
    $temperature = (float)$input['temperature'];
    $test_date = $input['test_date'] ?? date('Y-m-d H:i:s');
    $notes = $input['notes'] ?? '';

    // Validate ranges
    if ($ph_level < 0 || $ph_level > 14) {
        throw new Exception("pH level must be between 0 and 14");
    }
    if ($tds_level < 0 || $tds_level > 5000) {
        throw new Exception("TDS level must be between 0 and 5000 mg/L");
    }
    if ($turbidity < 0 || $turbidity > 100) {
        throw new Exception("Turbidity must be between 0 and 100 NTU");
    }
    if ($temperature < -10 || $temperature > 50) {
        throw new Exception("Temperature must be between -10 and 50°C");
    }

    // Determine water quality status
    $quality_status = determineWaterQuality($tds_level, $turbidity, $ph_level);

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert into sensor_data table
        $sensor_stmt = $conn->prepare("
            INSERT INTO sensor_data (location_id, ph_level, tds_level, turbidity, temperature, recorded_datetime) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $sensor_stmt->bind_param("iddddd", $location_id, $ph_level, $tds_level, $turbidity, $temperature, $test_date);
        $sensor_stmt->execute();
        $sensor_data_id = $conn->insert_id;
        $sensor_stmt->close();

        // Insert into water_test_results table (if it exists) or create a custom table
        $test_stmt = $conn->prepare("
            INSERT INTO water_test_results 
            (worker_id, location_id, sensor_data_id, ph_level, tds_level, turbidity, temperature, 
             quality_status, test_date, notes, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $test_stmt->bind_param("iiiddddss", $worker_id, $location_id, $sensor_data_id, $ph_level, 
                               $tds_level, $turbidity, $temperature, $quality_status, $test_date, $notes);
        $test_stmt->execute();
        $test_result_id = $conn->insert_id;
        $test_stmt->close();

        // Log the test submission
        $log_stmt = $conn->prepare("
            INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) 
            SELECT m.id, ?, 'water_test', 'water_tested', ?, NOW()
            FROM markers m 
            WHERE m.field_worker_id = ? 
            LIMIT 1
        ");
        $log_reason = json_encode([
            'action' => 'water_test_submission',
            'location_id' => $location_id,
            'quality_status' => $quality_status,
            'test_result_id' => $test_result_id
        ]);
        $log_stmt->bind_param("isi", $worker_id, $log_reason, $worker_id);
        $log_stmt->execute();
        $log_stmt->close();

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Water test result submitted successfully',
            'data' => [
                'test_result_id' => $test_result_id,
                'sensor_data_id' => $sensor_data_id,
                'quality_status' => $quality_status,
                'test_date' => $test_date
            ]
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getWaterTests($conn, $worker_id, $input) {
    $limit = (int)($input['limit'] ?? 10);
    $offset = (int)($input['offset'] ?? 0);

    $stmt = $conn->prepare("
        SELECT 
            wtr.id,
            wtr.location_id,
            l.location_name,
            l.address,
            wtr.ph_level,
            wtr.tds_level,
            wtr.turbidity,
            wtr.temperature,
            wtr.quality_status,
            wtr.test_date,
            wtr.notes,
            wtr.created_at
        FROM water_test_results wtr
        LEFT JOIN location l ON wtr.location_id = l.location_id
        WHERE wtr.worker_id = ?
        ORDER BY wtr.test_date DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $worker_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tests = [];
    while ($row = $result->fetch_assoc()) {
        $tests[] = $row;
    }
    $stmt->close();

    // Get total count
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM water_test_results WHERE worker_id = ?");
    $count_stmt->bind_param("i", $worker_id);
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $tests,
        'pagination' => [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $total
        ]
    ]);
}

function getSensorData($conn, $worker_id, $input) {
    $location_id = $input['location_id'] ?? null;

    if ($location_id) {
        // Get latest sensor data for specific location
        $stmt = $conn->prepare("
            SELECT 
                sd.data_id,
                sd.location_id,
                l.location_name,
                l.address,
                sd.ph_level,
                sd.tds_level,
                sd.turbidity,
                sd.temperature,
                sd.recorded_datetime
            FROM sensor_data sd
            LEFT JOIN location l ON sd.location_id = l.location_id
            WHERE sd.location_id = ?
            ORDER BY sd.recorded_datetime DESC
            LIMIT 10
        ");
        $stmt->bind_param("i", $location_id);
    } else {
        // Get latest sensor data for all locations assigned to worker
        $stmt = $conn->prepare("
            SELECT 
                sd.data_id,
                sd.location_id,
                l.location_name,
                l.address,
                sd.ph_level,
                sd.tds_level,
                sd.turbidity,
                sd.temperature,
                sd.recorded_datetime
            FROM sensor_data sd
            LEFT JOIN location l ON sd.location_id = l.location_id
            LEFT JOIN markers m ON sd.location_id = m.id
            WHERE m.field_worker_id = ? OR m.assigned_worker = ?
            ORDER BY sd.recorded_datetime DESC
            LIMIT 20
        ");
        $stmt->bind_param("ii", $worker_id, $worker_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $sensor_data = [];
    while ($row = $result->fetch_assoc()) {
        $row['quality_status'] = determineWaterQuality($row['tds_level'], $row['turbidity'], $row['ph_level']);
        $sensor_data[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $sensor_data
    ]);
}

function getWaterSources($conn, $worker_id) {
    $stmt = $conn->prepare("
        SELECT DISTINCT
            l.location_id,
            l.location_name,
            l.address,
            l.lat,
            l.lng,
            COUNT(sd.data_id) as test_count,
            MAX(sd.recorded_datetime) as last_test
        FROM location l
        LEFT JOIN markers m ON l.location_id = m.id
        LEFT JOIN sensor_data sd ON l.location_id = sd.location_id
        WHERE m.field_worker_id = ? OR m.assigned_worker = ?
        GROUP BY l.location_id, l.location_name, l.address, l.lat, l.lng
        ORDER BY l.location_name
    ");
    $stmt->bind_param("ii", $worker_id, $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $sources = [];
    while ($row = $result->fetch_assoc()) {
        $sources[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $sources
    ]);
}

function determineWaterQuality($tds, $turbidity, $ph) {
    // TDS thresholds (mg/L)
    $tds_excellent = 300;
    $tds_good = 600;
    $tds_fair = 900;
    $tds_poor = 1200;
    
    // Turbidity thresholds (NTU)
    $turbidity_excellent = 1;
    $turbidity_good = 5;
    $turbidity_fair = 10;
    $turbidity_poor = 25;
    
    // pH thresholds
    $ph_min_good = 6.5;
    $ph_max_good = 8.5;
    $ph_min_fair = 6.0;
    $ph_max_fair = 9.0;
    
    // Determine status based on worst reading
    $status = 'excellent';
    
    // Check pH first (critical for health)
    if ($ph < 6.0 || $ph > 9.0) {
        $status = 'poor';
    } elseif ($ph < $ph_min_fair || $ph > $ph_max_fair) {
        $status = 'fair';
    }
    
    // Check TDS and Turbidity
    if ($tds > $tds_poor || $turbidity > $turbidity_poor) {
        $status = ($status === 'poor') ? 'poor' : 'poor';
    } elseif ($tds > $tds_fair || $turbidity > $turbidity_fair) {
        $status = ($status === 'poor' || $status === 'fair') ? $status : 'fair';
    } elseif ($tds > $tds_good || $turbidity > $turbidity_good) {
        $status = ($status === 'poor' || $status === 'fair') ? $status : 'good';
    } elseif ($tds <= $tds_excellent && $turbidity <= $turbidity_excellent && 
              $ph >= $ph_min_good && $ph <= $ph_max_good) {
        $status = 'excellent';
    }
    
    return $status;
}

$conn->close();
?>


