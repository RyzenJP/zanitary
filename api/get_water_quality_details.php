<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    $test_id = $_GET['test_id'] ?? null;
    
    if (!$test_id) {
        throw new Exception("Test ID is required");
    }
    
    $query = "
        SELECT 
            wq.*,
            c.name as client_name,
            c.email as client_email,
            fw.name as field_worker_name,
            fw.username as field_worker_username,
            v.name as verified_by_name
        FROM water_quality wq
        LEFT JOIN clients c ON wq.client_id = c.client_id
        LEFT JOIN users fw ON wq.field_worker_id = fw.id
        LEFT JOIN users v ON wq.verified_by = v.id
        WHERE wq.id = ?
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $test_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Test not found");
    }
    
    $data = $result->fetch_assoc();
    
    // Format dates
    $data['recorded_at'] = date('F d, Y h:i A', strtotime($data['recorded_at']));
    if ($data['verified_at']) {
        $data['verified_at'] = date('F d, Y h:i A', strtotime($data['verified_at']));
    }
    
    // Format values
    $data['tds_value'] = number_format($data['tds_value'], 2);
    $data['turbidity_value'] = number_format($data['turbidity_value'], 2);
    $data['ph_value'] = number_format($data['ph_value'], 2);
    if ($data['temperature']) {
        $data['temperature'] = number_format($data['temperature'], 1);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>

