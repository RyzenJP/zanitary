<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

header('Content-Type: application/json');

try {
    // Fetch recent inspections with field worker information and survey count
    $stmt = $conn->prepare("
        SELECT
            m.id,
            m.address,
            m.lat,
            m.lng,
            m.status,
            m.created_at,
            m.start_date as scheduled_date,
            COALESCE(m.assigned_worker, m.field_worker_id) as field_worker_id,
            m.details as remarks,
            u.username as field_worker_username,
            COALESCE(NULLIF(u.name, ''), u.username) as field_worker_name,
            m.water_supply_survey
        FROM markers m
        LEFT JOIN users u ON (COALESCE(m.assigned_worker, m.field_worker_id) = u.id AND u.role = 'field_worker')
        WHERE m.status IS NOT NULL
        ORDER BY 
            CASE 
                WHEN m.status = 'pending' THEN 1
                WHEN m.status = 'in-progress' THEN 2
                WHEN m.status = 'done' OR m.status = 'completed' THEN 3
                ELSE 4
            END,
            m.created_at DESC
        LIMIT 10
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $inspections = [];
    
    while ($inspection = $result->fetch_assoc()) {
        // Count surveys from JSON data
        $survey_count = 0;
        if (!empty($inspection['water_supply_survey'])) {
            $surveys = json_decode($inspection['water_supply_survey'], true);
            if (is_array($surveys)) {
                $survey_count = count($surveys);
            }
        }
        
        $inspections[] = [
            'id' => intval($inspection['id']),
            'address' => $inspection['address'] ?: 'Location not specified',
            'lat' => floatval($inspection['lat']),
            'lng' => floatval($inspection['lng']),
            'status' => $inspection['status'] ?: 'pending',
            'created_at' => $inspection['created_at'],
            'scheduled_date' => $inspection['scheduled_date'],
            'field_worker_id' => $inspection['field_worker_id'],
            'field_worker_username' => $inspection['field_worker_username'] ?: 'Unassigned',
            'field_worker_name' => $inspection['field_worker_name'] ?: 'Unassigned',
            'survey_count' => $survey_count
        ];
    }
    
    $stmt->close();

    echo json_encode([
        'success' => true,
        'inspections' => $inspections,
        'total_count' => count($inspections)
    ], JSON_NUMERIC_CHECK);

} catch (Exception $e) {
    error_log("Error fetching recent inspections: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>