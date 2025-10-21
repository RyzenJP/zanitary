<?php
header('Content-Type: application/json');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['marker_id']) || !isset($input['lat']) || !isset($input['lng'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Missing required parameters'
        ]);
        exit;
    }
    
    $markerId = intval($input['marker_id']);
    $lat = floatval($input['lat']);
    $lng = floatval($input['lng']);
    
    try {
        // Update the marker coordinates
        $query = "UPDATE markers SET lat = ?, lng = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ddi", $lat, $lng, $markerId);
        
        if ($stmt->execute()) {
            // Log the update
            $logQuery = "INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
            $logStmt = $conn->prepare($logQuery);
            $logStmt->bind_param("iiiss", $markerId, 1, 'coordinates_updated', 'coordinates_updated', 'Updated with accurate coordinates from barangay_coordinates table');
            $logStmt->execute();
            $logStmt->close();
            
            echo json_encode([
                'success' => true,
                'message' => 'Marker coordinates updated successfully',
                'marker_id' => $markerId,
                'new_coordinates' => ['lat' => $lat, 'lng' => $lng]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to update marker: ' . $stmt->error
            ]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid request method'
    ]);
}

$conn->close();
?>

