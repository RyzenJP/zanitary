<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    $status = $_GET['status'] ?? '';
    $worker_id = $_GET['worker_id'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Build the query
    $query = "SELECT m.id, m.address as location_name, m.lat as latitude, m.lng as longitude, 
                     u.name as field_worker_fullname, m.status, m.created_at, 'unknown' as water_status
              FROM markers m 
              LEFT JOIN users u ON m.assigned_to = u.id 
              WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if (!empty($status)) {
        $query .= " AND m.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if (!empty($worker_id)) {
        $query .= " AND m.assigned_to = ?";
        $params[] = $worker_id;
        $types .= 'i';
    }
    
    if (!empty($date_from)) {
        $query .= " AND DATE(m.created_at) >= ?";
        $params[] = $date_from;
        $types .= 's';
    }
    
    if (!empty($date_to)) {
        $query .= " AND DATE(m.created_at) <= ?";
        $params[] = $date_to;
        $types .= 's';
    }
    
    $query .= " ORDER BY m.created_at DESC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $markers = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $markers[] = [
                'id' => $row['id'],
                'location_name' => $row['location_name'],
                'latitude' => floatval($row['latitude']),
                'longitude' => floatval($row['longitude']),
                'field_worker_fullname' => $row['field_worker_fullname'],
                'status' => $row['status'],
                'water_status' => $row['water_status'],
                'created_at' => $row['created_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'markers' => $markers
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>