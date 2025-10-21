<?php
require_once '../includes/auth_middleware.php';
require_once '../db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$action = $_GET['action'] ?? '';
$client_id = $_SESSION['client_id'];

try {
    switch ($action) {
        case 'get_latest_reading':
            getLatestReading($conn, $client_id);
            break;
            
        case 'get_chart_data':
            $days = intval($_GET['days'] ?? 7);
            getChartData($conn, $client_id, $days);
            break;
            
        case 'get_quality_history':
            getQualityHistory($conn, $client_id);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("Client Water Quality API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}

function getLatestReading($conn, $client_id) {
    // Get the latest water quality reading for the client
    $query = "SELECT 
                wq.id,
                wq.client_id,
                wq.location,
                wq.tds_value,
                wq.turbidity_value,
                wq.status,
                wq.remarks,
                wq.admin_remarks,
                wq.recorded_at,
                c.name as client_name
              FROM water_quality wq
              JOIN clients c ON wq.client_id = c.client_id
              WHERE wq.client_id = ? 
                AND wq.verified_by IS NOT NULL
                AND wq.status IN ('Safe', 'Unsafe')
              ORDER BY wq.recorded_at DESC 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $classification = classifyWaterQuality($row['tds_value'], $row['turbidity_value']);
        
        $data = [
            'id' => $row['id'],
            'client_id' => $row['client_id'],
            'client_name' => $row['client_name'],
            'location' => $row['location'],
            'tds_value' => floatval($row['tds_value']),
            'turbidity_value' => floatval($row['turbidity_value']),
            'status' => $row['status'],
            'remarks' => $row['remarks'],
            'admin_remarks' => $row['admin_remarks'],
            'recorded_at' => $row['recorded_at'],
            'classification' => $classification,
            'tds_status' => getTdsStatus($row['tds_value']),
            'turbidity_status' => getTurbidityStatus($row['turbidity_value'])
        ];
        
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        echo json_encode(['success' => false, 'data' => null, 'message' => 'No water quality data available']);
    }
    
    $stmt->close();
}

function getChartData($conn, $client_id, $days) {
    $query = "SELECT 
                DATE(recorded_at) as date,
                AVG(tds_value) as avg_tds,
                AVG(turbidity_value) as avg_turbidity,
                status
              FROM water_quality 
              WHERE client_id = ? 
                AND recorded_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND verified_by IS NOT NULL
                AND status IN ('Safe', 'Unsafe')
              GROUP BY DATE(recorded_at), status
              ORDER BY date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $client_id, $days);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $labels = [];
    $tds = [];
    $turbidity = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = date('M j', strtotime($row['date']));
        $tds[] = floatval($row['avg_tds']);
        $turbidity[] = floatval($row['avg_turbidity']);
    }
    
    $data = [
        'labels' => $labels,
        'tds' => $tds,
        'turbidity' => $turbidity,
        'days' => $days
    ];
    
    echo json_encode(['success' => true, 'data' => $data]);
    
    $stmt->close();
}

function getQualityHistory($conn, $client_id) {
    $query = "SELECT 
                id,
                location,
                tds_value,
                turbidity_value,
                status,
                remarks,
                recorded_at
              FROM water_quality 
              WHERE client_id = ? 
              ORDER BY recorded_at DESC 
              LIMIT 20";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $history = [];
    while ($row = $result->fetch_assoc()) {
        $classification = classifyWaterQuality($row['tds_value'], $row['turbidity_value']);
        
        $history[] = [
            'id' => $row['id'],
            'location' => $row['location'],
            'tds_value' => floatval($row['tds_value']),
            'turbidity_value' => floatval($row['turbidity_value']),
            'status' => $row['status'],
            'remarks' => $row['remarks'],
            'recorded_at' => $row['recorded_at'],
            'classification' => $classification,
            'tds_status' => getTdsStatus($row['tds_value']),
            'turbidity_status' => getTurbidityStatus($row['turbidity_value'])
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $history]);
    
    $stmt->close();
}

function classifyWaterQuality($tds, $turbidity) {
    // Water Quality Classification Logic
    if ($tds <= 300 && $turbidity <= 1.0) {
        return [
            'status' => 'Excellent',
            'color' => 'success',
            'icon' => 'check-circle-fill',
            'description' => 'Your water is safe for drinking and all household uses'
        ];
    } elseif ($tds <= 600 && $turbidity <= 3.0) {
        return [
            'status' => 'Good',
            'color' => 'warning',
            'icon' => 'exclamation-triangle-fill',
            'description' => 'Your water is usable but may need filtration for drinking'
        ];
    } else {
        return [
            'status' => 'Bad',
            'color' => 'danger',
            'icon' => 'x-circle-fill',
            'description' => 'Your water may not be safe for drinking without treatment'
        ];
    }
}

function getTdsStatus($tds) {
    if ($tds <= 300) {
        return 'Excellent Quality';
    } elseif ($tds <= 600) {
        return 'Good Quality';
    } else {
        return 'Fair Quality';
    }
}

function getTurbidityStatus($turbidity) {
    if ($turbidity <= 0.5) {
        return 'Clear';
    } elseif ($turbidity <= 1.0) {
        return 'Slightly Cloudy';
    } elseif ($turbidity <= 3.0) {
        return 'Cloudy';
    } else {
        return 'Very Cloudy';
    }
}
?>