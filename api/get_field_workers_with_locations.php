<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    // Get field workers with their current locations and status
    $query = "SELECT 
                fw.id as field_worker_id,
                fw.username,
                fw.name as full_name,
                fw.status,
                fw.last_location_lat as latitude,
                fw.last_location_lng as longitude,
                fw.last_updated,
                fw.is_active,
                COUNT(t.id) as active_tasks
              FROM field_workers fw
              LEFT JOIN tasks t ON fw.id = t.assigned_to AND t.status IN ('pending', 'in_progress')
              WHERE fw.is_active = 1
              GROUP BY fw.id
              ORDER BY fw.last_updated DESC";
    
    $result = $conn->query($query);
    
    $field_workers = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $field_workers[] = [
                'field_worker_id' => $row['field_worker_id'],
                'username' => $row['username'],
                'full_name' => $row['full_name'],
                'status' => $row['status'] ?: 'offline',
                'latitude' => floatval($row['latitude']),
                'longitude' => floatval($row['longitude']),
                'last_updated' => $row['last_updated'],
                'is_active' => (bool)$row['is_active'],
                'active_tasks' => intval($row['active_tasks'])
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'field_workers' => $field_workers,
        'count' => count($field_workers)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

