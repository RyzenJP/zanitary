<?php
/**
 * API endpoint for field workers to submit water quality data
 */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../db.php';

// Check if user is logged in and is a field worker
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_worker') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Field worker role required.']);
    exit;
}

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }
    
    // Validate required fields
    $required_fields = ['client_id', 'location', 'tds_value', 'turbidity_value', 'ph_value'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            http_response_code(400);
            echo json_encode(['error' => "Field '$field' is required"]);
            exit;
        }
    }
    
    $field_worker_id = $_SESSION['user_id'];
    $client_id = (int)$input['client_id'];
    $location = trim($input['location']);
    $tds_value = (float)$input['tds_value'];
    $turbidity_value = (float)$input['turbidity_value'];
    $ph_value = (float)$input['ph_value'];
    $temperature = isset($input['temperature']) ? (float)$input['temperature'] : null;
    $remarks = trim($input['remarks'] ?? '');
    
    // Validate data ranges
    if ($tds_value < 0 || $tds_value > 2000) {
        http_response_code(400);
        echo json_encode(['error' => 'TDS value must be between 0 and 2000 ppm']);
        exit;
    }
    
    if ($turbidity_value < 0 || $turbidity_value > 100) {
        http_response_code(400);
        echo json_encode(['error' => 'Turbidity value must be between 0 and 100 NTU']);
        exit;
    }
    
    if ($ph_value < 0 || $ph_value > 14) {
        http_response_code(400);
        echo json_encode(['error' => 'pH value must be between 0 and 14']);
        exit;
    }
    
    // Determine water quality status
    $status = 'Safe';
    if ($tds_value > 500 || $turbidity_value > 5 || $ph_value < 6.5 || $ph_value > 8.5) {
        $status = 'Unsafe';
    }
    
    // Verify client exists
    $client_check = $conn->prepare("SELECT client_id, name FROM clients WHERE client_id = ?");
    $client_check->bind_param("i", $client_id);
    $client_check->execute();
    $client_result = $client_check->get_result();
    
    if ($client_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Client not found']);
        exit;
    }
    
    $client = $client_result->fetch_assoc();
    $client_check->close();
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert into water_quality table
        $stmt = $conn->prepare("
            INSERT INTO water_quality 
            (client_id, field_worker_id, location, tds_value, turbidity_value, ph_value, 
             temperature, status, remarks, recorded_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->bind_param("iisddddss", 
            $client_id, $field_worker_id, $location, $tds_value, $turbidity_value, 
            $ph_value, $temperature, $status, $remarks
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to insert water quality data: ' . $stmt->error);
        }
        
        $water_quality_id = $conn->insert_id;
        $stmt->close();
        
        // Create notification for admin
        $notification_message = "New water quality test submitted by field worker for client: " . $client['name'] . " at location: " . $location . ". Status: " . $status;
        
        // Try to create notification with error handling
        try {
            $notif_stmt = $conn->prepare("
                INSERT INTO notifications 
                (user_id, type, title, message, created_at) 
                VALUES (1, 'water_quality_test', 'New Water Quality Test', ?, NOW())
            ");
            
            $notif_stmt->bind_param("s", $notification_message);
            $notif_stmt->execute();
            $notif_stmt->close();
        } catch (Exception $e) {
            // Log error but don't stop the process
            error_log("Notification creation failed: " . $e->getMessage());
        }
        
        // Create notification for client
        $client_notif_message = "New water quality test results available for location: " . $location . ". Status: " . $status . " (Pending verification)";
        
        $client_notif_stmt = $conn->prepare("
            INSERT INTO water_quality_notifications 
            (client_id, water_quality_id, notification_type, message, sent_via) 
            VALUES (?, ?, 'new_result', ?, 'in_app')
        ");
        
        $client_notif_stmt->bind_param("iis", $client_id, $water_quality_id, $client_notif_message);
        $client_notif_stmt->execute();
        $client_notif_stmt->close();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Water quality test submitted successfully',
            'data' => [
                'water_quality_id' => $water_quality_id,
                'client_name' => $client['name'],
                'location' => $location,
                'status' => $status,
                'tds_value' => $tds_value,
                'turbidity_value' => $turbidity_value,
                'ph_value' => $ph_value,
                'recorded_at' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

$conn->close();
?>


