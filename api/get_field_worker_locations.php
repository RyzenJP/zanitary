<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    // Get field worker locations from markers table
    $query = "SELECT m.id, m.address as location_name, m.lat as latitude, m.lng as longitude, 
                     u.name as full_name, m.status, m.created_at
              FROM markers m 
              LEFT JOIN users u ON m.assigned_to = u.id 
              WHERE u.role = 'field_worker' AND u.is_active = 1
              ORDER BY m.created_at DESC";
    
    $result = $conn->query($query);
    
    $locations = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $locations[] = [
                'id' => $row['id'],
                'location_name' => $row['location_name'],
                'latitude' => floatval($row['latitude']),
                'longitude' => floatval($row['longitude']),
                'field_worker_name' => $row['full_name'],
                'status' => $row['status'],
                'created_at' => $row['created_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'locations' => $locations
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>