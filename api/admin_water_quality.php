<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

include '../db.php';
session_start();

try {
    // Check if user is logged in and is admin
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access. Admin authentication required.");
    }

    $admin_id = $_SESSION['user_id'];
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'verify_test':
            verifyTest($conn, $admin_id, $input);
            break;
        case 'update_status':
            updateStatus($conn, $admin_id, $input);
            break;
        case 'get_statistics':
            getStatistics($conn);
            break;
        case 'export_data':
            exportData($conn);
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

function verifyTest($conn, $admin_id, $input) {
    if (!isset($input['test_id'])) {
        throw new Exception("Test ID is required");
    }

    $test_id = (int)$input['test_id'];
    $admin_remarks = $input['admin_remarks'] ?? '';

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update water_quality table
        $stmt = $conn->prepare("
            UPDATE water_quality 
            SET verified_by = ?, 
                verified_at = NOW(),
                admin_remarks = CONCAT(IFNULL(admin_remarks, ''), '\n[Verified] ', ?)
            WHERE id = ?
        ");
        $stmt->bind_param("isi", $admin_id, $admin_remarks, $test_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception("Test not found or already verified");
        }
        $stmt->close();

        // Get test details
        $test_stmt = $conn->prepare("
            SELECT wq.*, c.client_id, c.client_name
            FROM water_quality wq
            LEFT JOIN clients c ON wq.client_id = c.client_id
            WHERE wq.id = ?
        ");
        $test_stmt->bind_param("i", $test_id);
        $test_stmt->execute();
        $test = $test_stmt->get_result()->fetch_assoc();
        $test_stmt->close();

        // Create notification for client
        if ($test && $test['client_id']) {
            $notification_message = "Your water quality test has been verified by admin. Status: " . $test['status'];
            $notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES (?, ?, 'status_update', ?, 'in_app')
            ");
            $notif_stmt->bind_param("iis", $test['client_id'], $test_id, $notification_message);
            $notif_stmt->execute();
            $notif_stmt->close();
        }

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Test verified successfully',
            'data' => [
                'test_id' => $test_id,
                'verified_by' => $admin_id,
                'verified_at' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function updateStatus($conn, $admin_id, $input) {
    if (!isset($input['test_id']) || !isset($input['status'])) {
        throw new Exception("Test ID and status are required");
    }

    $test_id = (int)$input['test_id'];
    $status = $input['status'];
    $admin_remarks = $input['admin_remarks'] ?? '';

    // Validate status
    if (!in_array($status, ['Safe', 'Unsafe'])) {
        throw new Exception("Invalid status value");
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update water_quality table
        $stmt = $conn->prepare("
            UPDATE water_quality 
            SET status = ?,
                admin_remarks = CONCAT(IFNULL(admin_remarks, ''), '\n[Status Update] ', ?),
                verified_by = ?,
                verified_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("ssii", $status, $admin_remarks, $admin_id, $test_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception("Test not found");
        }
        $stmt->close();

        // Get test details
        $test_stmt = $conn->prepare("
            SELECT wq.*, c.client_id, c.client_name
            FROM water_quality wq
            LEFT JOIN clients c ON wq.client_id = c.client_id
            WHERE wq.id = ?
        ");
        $test_stmt->bind_param("i", $test_id);
        $test_stmt->execute();
        $test = $test_stmt->get_result()->fetch_assoc();
        $test_stmt->close();

        // Create notification for client
        if ($test && $test['client_id']) {
            $notification_message = "Water status updated to: " . $status . ". " . $admin_remarks;
            $notif_type = ($status === 'Unsafe') ? 'alert' : 'status_update';
            
            $notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES (?, ?, ?, ?, 'in_app')
            ");
            $notif_stmt->bind_param("iiss", $test['client_id'], $test_id, $notif_type, $notification_message);
            $notif_stmt->execute();
            $notif_stmt->close();
        }

        // Create alert if unsafe
        if ($status === 'Unsafe' && $test) {
            $alert_message = "Unsafe water detected at " . $test['location'] . ". Immediate attention required.";
            $alert_params = json_encode([
                'tds' => $test['tds_value'],
                'turbidity' => $test['turbidity_value'],
                'ph' => $test['ph_value']
            ]);
            
            $alert_stmt = $conn->prepare("
                INSERT INTO water_quality_alerts 
                (alert_type, location_id, message, parameters) 
                VALUES ('critical', NULL, ?, ?)
            ");
            $alert_stmt->bind_param("ss", $alert_message, $alert_params);
            $alert_stmt->execute();
            $alert_stmt->close();
        }

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully',
            'data' => [
                'test_id' => $test_id,
                'status' => $status,
                'updated_by' => $admin_id
            ]
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getStatistics($conn) {
    $stats_query = "
        SELECT 
            COUNT(*) as total_tests,
            SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_tests,
            SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_tests,
            SUM(CASE WHEN verified_by IS NOT NULL THEN 1 ELSE 0 END) as verified_tests,
            SUM(CASE WHEN verified_by IS NULL THEN 1 ELSE 0 END) as pending_verification,
            AVG(tds_value) as avg_tds,
            AVG(turbidity_value) as avg_turbidity,
            AVG(ph_value) as avg_ph
        FROM water_quality
        WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ";
    
    $result = $conn->query($stats_query);
    $stats = $result->fetch_assoc();

    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

function exportData($conn) {
    $query = "
        SELECT 
            wq.id,
            wq.recorded_at,
            c.client_name,
            wq.location,
            u.name as field_worker_name,
            wq.tds_value,
            wq.turbidity_value,
            wq.ph_value,
            wq.temperature,
            wq.status,
            wq.remarks,
            wq.admin_remarks,
            admin.name as verified_by_name,
            wq.verified_at
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users u ON wq.field_worker_id = u.id
        LEFT JOIN users admin ON wq.verified_by = admin.id
        ORDER BY wq.recorded_at DESC
    ";
    
    $result = $conn->query($query);
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=water_quality_export_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add headers
    fputcsv($output, ['ID', 'Date', 'Client', 'Location', 'Field Worker', 'TDS (ppm)', 'Turbidity (NTU)', 
                      'pH', 'Temperature', 'Status', 'Remarks', 'Admin Remarks', 'Verified By', 'Verified At']);
    
    // Add data
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['recorded_at'],
            $row['client_name'],
            $row['location'],
            $row['field_worker_name'],
            $row['tds_value'],
            $row['turbidity_value'],
            $row['ph_value'],
            $row['temperature'],
            $row['status'],
            $row['remarks'],
            $row['admin_remarks'],
            $row['verified_by_name'],
            $row['verified_at']
        ]);
    }
    
    fclose($output);
    exit();
}

$conn->close();
?>

