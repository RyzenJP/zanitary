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
        case 'get_sensor_data':
            getSensorData($conn);
            break;
        case 'submit_field_test':
            submitFieldTest($conn, $input);
            break;
        case 'get_admin_data':
            getAdminData($conn, $input);
            break;
        case 'update_status':
            updateStatus($conn, $input);
            break;
        case 'get_client_data':
            getClientData($conn, $input);
            break;
        case 'export_data':
            exportData($conn, $input);
            break;
        case 'get_notifications':
            getNotifications($conn, $input);
            break;
        case 'mark_notification_read':
            markNotificationRead($conn, $input);
            break;
        case 'sync_sensor_data':
            syncSensorData($conn);
            break;
        case 'get_chart_data':
            getChartData($conn, $input);
            break;
        case 'get_client_chart_data':
            getClientChartData($conn, $input);
            break;
        case 'get_test_details':
            getTestDetails($conn, $input);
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

function getSensorData($conn) {
    // Get latest sensor data from existing tables
    $query = "
        SELECT 
            sd.data_id,
            sd.location_id,
            l.location_name,
            l.address,
            sd.tds_level,
            sd.turbidity,
            sd.ph_level,
            sd.temperature,
            sd.recorded_datetime,
            CASE 
                WHEN sd.tds_level > 1200 OR sd.turbidity > 25 THEN 'Unsafe'
                WHEN sd.tds_level > 900 OR sd.turbidity > 10 THEN 'Unsafe'
                WHEN sd.tds_level > 600 OR sd.turbidity > 5 THEN 'Safe'
                WHEN sd.tds_level > 300 OR sd.turbidity > 1 THEN 'Safe'
                ELSE 'Safe'
            END as calculated_status
        FROM sensor_data sd
        LEFT JOIN location l ON sd.location_id = l.location_id
        ORDER BY sd.recorded_datetime DESC
        LIMIT 50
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

function submitFieldTest($conn, $input) {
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
        
        // Create notification for client
        $notification_message = "New water quality test results available for location: " . $input['location'] . ". Status: " . $status;
        
        $notif_stmt = $conn->prepare("
            INSERT INTO water_quality_notifications 
            (client_id, water_quality_id, notification_type, message, sent_via) 
            VALUES (?, ?, 'new_result', ?, 'in_app')
        ");
        
        $notif_stmt->bind_param("iis", $input['client_id'], $water_quality_id, $notification_message);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Water quality test submitted successfully',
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

function getAdminData($conn, $input) {
    // Check if user is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $limit = (int)($input['limit'] ?? 20);
    $offset = (int)($input['offset'] ?? 0);
    $status_filter = $input['status'] ?? '';
    $location_filter = $input['location'] ?? '';
    $date_from = $input['date_from'] ?? '';
    $date_to = $input['date_to'] ?? '';

    $where_conditions = [];
    $params = [];
    $param_types = "";

    if ($status_filter) {
        $where_conditions[] = "wq.status = ?";
        $params[] = $status_filter;
        $param_types .= "s";
    }

    if ($location_filter) {
        $where_conditions[] = "wq.location LIKE ?";
        $params[] = "%$location_filter%";
        $param_types .= "s";
    }

    if ($date_from) {
        $where_conditions[] = "wq.recorded_at >= ?";
        $params[] = $date_from;
        $param_types .= "s";
    }

    if ($date_to) {
        $where_conditions[] = "wq.recorded_at <= ?";
        $params[] = $date_to;
        $param_types .= "s";
    }

    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

    $query = "
        SELECT 
            wq.id,
            wq.client_id,
            c.client_name,
            c.email as client_email,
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
            wq.recorded_at,
            wq.updated_at
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users u ON wq.field_worker_id = u.id
        LEFT JOIN users admin ON wq.verified_by = admin.id
        $where_clause
        ORDER BY wq.recorded_at DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = $limit;
    $params[] = $offset;
    $param_types .= "ii";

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

    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM water_quality wq $where_clause";
    $count_stmt = $conn->prepare($count_query);
    if (!empty($params) && count($params) > 2) {
        $count_params = array_slice($params, 0, -2); // Remove limit and offset
        $count_param_types = substr($param_types, 0, -2);
        $count_stmt->bind_param($count_param_types, ...$count_params);
    }
    $count_stmt->execute();
    $total = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $total
        ]
    ]);
}

function updateStatus($conn, $input) {
    // Check if user is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $admin_id = $_SESSION['user_id'];
    $water_quality_id = $input['water_quality_id'];
    $new_status = $input['status'];
    $admin_remarks = $input['admin_remarks'] ?? '';

    if (!in_array($new_status, ['Safe', 'Unsafe'])) {
        throw new Exception("Invalid status. Must be 'Safe' or 'Unsafe'");
    }

    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get client_id for notification
        $client_stmt = $conn->prepare("SELECT client_id, status as old_status FROM water_quality WHERE id = ?");
        $client_stmt->bind_param("i", $water_quality_id);
        $client_stmt->execute();
        $client_data = $client_stmt->get_result()->fetch_assoc();
        $client_stmt->close();

        if (!$client_data) {
            throw new Exception("Water quality record not found");
        }

        // Update water quality record
        $update_stmt = $conn->prepare("
            UPDATE water_quality 
            SET status = ?, admin_remarks = ?, verified_by = ?, verified_at = NOW() 
            WHERE id = ?
        ");
        $update_stmt->bind_param("ssii", $new_status, $admin_remarks, $admin_id, $water_quality_id);
        $update_stmt->execute();
        $update_stmt->close();

        // Create notification if status changed
        if ($client_data['old_status'] !== $new_status) {
            $notification_message = "Water quality status updated for your location. New status: " . $new_status;
            if ($admin_remarks) {
                $notification_message .= ". Admin remarks: " . $admin_remarks;
            }

            $notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES (?, ?, 'status_change', ?, 'in_app')
            ");
            $notif_stmt->bind_param("iis", $client_data['client_id'], $water_quality_id, $notification_message);
            $notif_stmt->execute();
            $notif_stmt->close();
        }

        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully',
            'data' => [
                'water_quality_id' => $water_quality_id,
                'new_status' => $new_status,
                'notification_sent' => $client_data['old_status'] !== $new_status
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getClientData($conn, $input) {
    // Check if user is a client
    if (!isset($_SESSION['client_id'])) {
        throw new Exception("Unauthorized access. Client authentication required.");
    }

    $client_id = $_SESSION['client_id'];
    $limit = (int)($input['limit'] ?? 10);

    $query = "
        SELECT 
            wq.id,
            wq.location,
            wq.tds_value,
            wq.turbidity_value,
            wq.ph_value,
            wq.temperature,
            wq.status,
            wq.admin_remarks,
            wq.recorded_at,
            wq.verified_at
        FROM water_quality wq
        WHERE wq.client_id = ?
        ORDER BY wq.recorded_at DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $client_id, $limit);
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

function getNotifications($conn, $input) {
    $client_id = $input['client_id'] ?? $_SESSION['client_id'] ?? null;
    
    if (!$client_id) {
        throw new Exception("Client ID required");
    }

    $limit = (int)($input['limit'] ?? 20);

    $query = "
        SELECT 
            n.id,
            n.notification_type,
            n.message,
            n.sent_via,
            n.is_read,
            n.sent_at,
            n.read_at,
            wq.location,
            wq.status
        FROM water_quality_notifications n
        LEFT JOIN water_quality wq ON n.water_quality_id = wq.id
        WHERE n.client_id = ?
        ORDER BY n.sent_at DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $client_id, $limit);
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

function markNotificationRead($conn, $input) {
    $notification_id = $input['notification_id'];
    $client_id = $input['client_id'] ?? $_SESSION['client_id'] ?? null;
    
    if (!$client_id) {
        throw new Exception("Client ID required");
    }

    $stmt = $conn->prepare("
        UPDATE water_quality_notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE id = ? AND client_id = ?
    ");
    $stmt->bind_param("ii", $notification_id, $client_id);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Notification marked as read'
    ]);
}

function syncSensorData($conn) {
    // This function syncs data from existing sensor tables to water_quality table
    // Get latest sensor data that hasn't been synced yet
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
        LIMIT 100
    ";

    $result = $conn->query($query);
    $synced_count = 0;

    while ($row = $result->fetch_assoc()) {
        // Determine status
        $status = determineWaterQualityStatus($row['tds_level'], $row['turbidity'], $row['ph_level']);
        
        // Find client for this location (you may need to adjust this logic)
        $client_query = "SELECT client_id FROM clients WHERE location_id = ? LIMIT 1";
        $client_stmt = $conn->prepare($client_query);
        $client_stmt->bind_param("i", $row['location_id']);
        $client_stmt->execute();
        $client_result = $client_stmt->get_result();
        
        if ($client_result->num_rows > 0) {
            $client_id = $client_result->fetch_assoc()['client_id'];
            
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

function exportData($conn, $input) {
    // Check if user is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $format = $input['format'] ?? 'csv';
    $date_from = $input['date_from'] ?? '';
    $date_to = $input['date_to'] ?? '';

    $where_conditions = [];
    $params = [];
    $param_types = "";

    if ($date_from) {
        $where_conditions[] = "wq.recorded_at >= ?";
        $params[] = $date_from;
        $param_types .= "s";
    }

    if ($date_to) {
        $where_conditions[] = "wq.recorded_at <= ?";
        $params[] = $date_to;
        $param_types .= "s";
    }

    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

    $query = "
        SELECT 
            wq.id,
            c.client_name,
            u.name as field_worker_name,
            wq.location,
            wq.tds_value,
            wq.turbidity_value,
            wq.ph_value,
            wq.temperature,
            wq.status,
            wq.remarks,
            wq.admin_remarks,
            admin.name as verified_by_name,
            wq.verified_at,
            wq.recorded_at
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users u ON wq.field_worker_id = u.id
        LEFT JOIN users admin ON wq.verified_by = admin.id
        $where_clause
        ORDER BY wq.recorded_at DESC
    ";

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

    if ($format === 'csv') {
        // Generate CSV
        $csv = "ID,Client Name,Field Worker,Location,TDS (ppm),Turbidity (NTU),pH,Temperature (°C),Status,Remarks,Admin Remarks,Verified By,Verified At,Recorded At\n";
        
        foreach ($data as $row) {
            $csv .= '"' . implode('","', [
                $row['id'],
                $row['client_name'],
                $row['field_worker_name'],
                $row['location'],
                $row['tds_value'],
                $row['turbidity_value'],
                $row['ph_value'],
                $row['temperature'],
                $row['status'],
                $row['remarks'],
                $row['admin_remarks'],
                $row['verified_by_name'],
                $row['verified_at'],
                $row['recorded_at']
            ]) . "\"\n";
        }
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="water_quality_report_' . date('Y-m-d') . '.csv"');
        echo $csv;
        exit;
    } else {
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    }
}

function getChartData($conn, $input) {
    // Check if user is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $type = $input['type'] ?? 'trend';
    
    if ($type === 'trend') {
        // Get daily trend data for the last 30 days
        $query = "
            SELECT 
                DATE(recorded_at) as date,
                SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
                SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count
            FROM water_quality
            WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(recorded_at)
            ORDER BY date ASC
        ";
        
        $result = $conn->query($query);
        $labels = [];
        $safe_data = [];
        $unsafe_data = [];
        
        while ($row = $result->fetch_assoc()) {
            $labels[] = date('M j', strtotime($row['date']));
            $safe_data[] = (int)$row['safe_count'];
            $unsafe_data[] = (int)$row['unsafe_count'];
        }
        
        echo json_encode([
            'success' => true,
            'labels' => $labels,
            'safe_data' => $safe_data,
            'unsafe_data' => $unsafe_data
        ]);
        
    } elseif ($type === 'distribution') {
        // Get status distribution
        $query = "
            SELECT 
                status,
                COUNT(*) as count
            FROM water_quality
            WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY status
        ";
        
        $result = $conn->query($query);
        $labels = [];
        $data = [];
        
        while ($row = $result->fetch_assoc()) {
            $labels[] = $row['status'];
            $data[] = (int)$row['count'];
        }
        
        echo json_encode([
            'success' => true,
            'labels' => $labels,
            'data' => $data
        ]);
    }
}

function getClientChartData($conn, $input) {
    $client_id = $input['client_id'] ?? $_SESSION['client_id'] ?? null;
    
    if (!$client_id) {
        throw new Exception("Client ID required");
    }

    // Get client's test data for the last 30 days
    $query = "
        SELECT 
            recorded_at,
            tds_value,
            turbidity_value,
            ph_value
        FROM water_quality
        WHERE client_id = ? 
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY recorded_at ASC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $labels = [];
    $tds_data = [];
    $turbidity_data = [];
    $ph_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = date('M j', strtotime($row['recorded_at']));
        $tds_data[] = (float)$row['tds_value'];
        $turbidity_data[] = (float)$row['turbidity_value'];
        $ph_data[] = (float)$row['ph_value'];
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'tds_data' => $tds_data,
        'turbidity_data' => $turbidity_data,
        'ph_data' => $ph_data
    ]);
}

function getTestDetails($conn, $input) {
    // Check if user is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $test_id = $input['test_id'];
    
    $query = "
        SELECT 
            wq.*,
            c.client_name,
            u.name as field_worker_name,
            admin.name as verified_by_name
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users u ON wq.field_worker_id = u.id
        LEFT JOIN users admin ON wq.verified_by = admin.id
        WHERE wq.id = ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $test_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $test_data = $result->fetch_assoc();
    $stmt->close();

    if (!$test_data) {
        throw new Exception("Test record not found");
    }

    echo json_encode([
        'success' => true,
        'data' => $test_data
    ]);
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

$conn->close();
?>
