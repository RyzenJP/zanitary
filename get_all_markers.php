<?php
header('Content-Type: application/json');
include 'db.php';

try {
    // Use the existing markers table structure - simplified version
    $query = "
        SELECT 
            m.id,
            m.address as location_name,
            m.lat as latitude,
            m.lng as longitude,
            m.status,
            m.assigned_worker as field_worker_id,
            m.created_at,
            m.details,
            m.start_date,
            m.end_date,
            m.water_supply_survey,
            m.food_establishment_survey,
            u.username as field_worker_username,
            u.name as field_worker_fullname
        FROM markers m
        LEFT JOIN users u ON m.assigned_worker = u.id
        WHERE m.lat IS NOT NULL 
        AND m.lng IS NOT NULL 
        AND m.lat != 0 
        AND m.lng != 0
        ORDER BY m.created_at DESC
    ";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $markers = [];
    while ($row = $result->fetch_assoc()) {
        // Ensure coordinates are valid numbers
        $lat = floatval($row['latitude']);
        $lng = floatval($row['longitude']);
        
        if ($lat != 0 && $lng != 0) {
            $markers[] = [
                'id' => $row['id'],
                'task_name' => $row['details'] ?: 'Location Survey',
                'location_name' => $row['location_name'],
                'lat' => $lat,
                'lng' => $lng,
                'status' => $row['status'],
                'field_worker_id' => $row['field_worker_id'],
                'field_worker_username' => $row['field_worker_username'],
                'field_worker_fullname' => $row['field_worker_fullname'],
                'created_at' => $row['created_at'],
                'details' => $row['details'],
                'start_date' => $row['start_date'],
                'end_date' => $row['end_date'],
                'water_supply_survey' => $row['water_supply_survey'],
                'food_establishment_survey' => $row['food_establishment_survey'],
                'water_status' => 'unknown' // Default since we don't have water analytics yet
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'markers' => $markers,
        'total' => count($markers)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'markers' => []
    ]);
}

$conn->close();
?>
