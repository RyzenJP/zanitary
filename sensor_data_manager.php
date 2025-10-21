<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Function to determine water quality status based on sensor readings
function getWaterQualityStatus($tds, $turbidity) {
    // TDS thresholds (mg/L)
    $tds_excellent = 300;  // 0-300: Excellent
    $tds_good = 600;       // 301-600: Good
    $tds_fair = 900;       // 601-900: Fair
    $tds_poor = 1200;      // 901-1200: Poor
    $tds_unsafe = 1200;    // >1200: Unsafe
    
    // Turbidity thresholds (NTU)
    $turbidity_excellent = 1;   // 0-1: Excellent
    $turbidity_good = 5;        // 1.1-5: Good
    $turbidity_fair = 10;       // 5.1-10: Fair
    $turbidity_poor = 25;       // 10.1-25: Poor
    $turbidity_unsafe = 25;     // >25: Unsafe
    
    // Determine status based on worst reading
    $status = 'safe';
    $color = 'green';
    
    if ($tds > $tds_unsafe || $turbidity > $turbidity_unsafe) {
        $status = 'unsafe';
        $color = 'red';
    } elseif ($tds > $tds_poor || $turbidity > $turbidity_poor) {
        $status = 'warning';
        $color = 'yellow';
    } elseif ($tds > $tds_fair || $turbidity > $turbidity_fair) {
        $status = 'fair';
        $color = 'orange';
    } elseif ($tds > $tds_good || $turbidity > $turbidity_good) {
        $status = 'good';
        $color = 'blue';
    }
    
    return [
        'status' => $status,
        'color' => $color,
        'tds_level' => $tds,
        'turbidity_level' => $turbidity
    ];
}

// Handle POST request for adding sensor data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_sensor_data') {
        $location_id = isset($_POST['location_id']) ? intval($_POST['location_id']) : 0;
        $tds_level = isset($_POST['tds_level']) ? floatval($_POST['tds_level']) : 0;
        $turbidity = isset($_POST['turbidity']) ? floatval($_POST['turbidity']) : 0;
        $temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : 0;
        $ph_level = isset($_POST['ph_level']) ? floatval($_POST['ph_level']) : 7.0;
        
        if ($location_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid location ID']);
            exit;
        }
        
        // Get water quality status
        $quality_status = getWaterQualityStatus($tds_level, $turbidity);
        
        // Insert sensor data
        $insertQuery = "INSERT INTO sensor_data (location_id, tds_level, turbidity, temperature, ph_level, recorded_datetime) 
                       VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("idddd", $location_id, $tds_level, $turbidity, $temperature, $ph_level);
        
        if ($stmt->execute()) {
            $data_id = $conn->insert_id;
            
            // Create notification if water quality is unsafe
            if ($quality_status['status'] === 'unsafe') {
                $notificationQuery = "INSERT INTO notification (receiver_type, receiver_id, message, type, admin_id) 
                                    VALUES ('admin', 1, 'URGENT: Unsafe water quality detected at location ID: $location_id. TDS: $tds_level, Turbidity: $turbidity', 'alert', 1)";
                $notifStmt = $conn->prepare($notificationQuery);
                $notifStmt->execute();
                $notifStmt->close();
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Sensor data added successfully',
                'water_quality' => $quality_status
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add sensor data: ' . $stmt->error]);
        }
        
        $stmt->close();
        exit;
    }
}

// Handle GET request for fetching sensor data
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'get_latest_readings') {
        $location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : 0;
        
        if ($location_id > 0) {
            // Get latest reading for specific location
            $query = "SELECT * FROM sensor_data WHERE location_id = ? ORDER BY recorded_datetime DESC LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $location_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $quality_status = getWaterQualityStatus($data['tds_level'], $data['turbidity']);
                $data['water_quality'] = $quality_status;
                echo json_encode(['success' => true, 'data' => $data]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No sensor data found for this location']);
            }
            $stmt->close();
        } else {
            // Get latest readings for all locations
            $query = "SELECT sd.*, l.location_name, l.address 
                     FROM sensor_data sd 
                     JOIN location l ON sd.location_id = l.location_id 
                     WHERE sd.recorded_datetime = (
                         SELECT MAX(recorded_datetime) 
                         FROM sensor_data sd2 
                         WHERE sd2.location_id = sd.location_id
                     )
                     ORDER BY sd.recorded_datetime DESC";
            
            $result = $conn->query($query);
            $readings = [];
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $quality_status = getWaterQualityStatus($row['tds_level'], $row['turbidity']);
                    $row['water_quality'] = $quality_status;
                    $readings[] = $row;
                }
                echo json_encode(['success' => true, 'data' => $readings]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to fetch sensor data']);
            }
        }
        exit;
    }
    
    if ($action === 'get_historical_data') {
        $location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : 0;
        $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
        
        if ($location_id > 0) {
            $query = "SELECT * FROM sensor_data 
                     WHERE location_id = ? 
                     AND recorded_datetime >= DATE_SUB(NOW(), INTERVAL ? DAY)
                     ORDER BY recorded_datetime ASC";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $location_id, $days);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $historical_data = [];
            while ($row = $result->fetch_assoc()) {
                $quality_status = getWaterQualityStatus($row['tds_level'], $row['turbidity']);
                $row['water_quality'] = $quality_status;
                $historical_data[] = $row;
            }
            
            echo json_encode(['success' => true, 'data' => $historical_data]);
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Location ID required']);
        }
        exit;
    }
}

$conn->close();
?>
