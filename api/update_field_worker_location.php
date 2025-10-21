<?php
session_start();

// Check if user is logged in and is a field worker
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'field_worker') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access denied. Field worker role required.']);
    exit;
}

// Include database connection
require_once __DIR__ . '/../db.php';

// Set JSON header
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $latitude = filter_var($input['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($input['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $status = $input['status'] ?? 'active';
    $current_task_id = filter_var($input['current_task_id'] ?? null, FILTER_VALIDATE_INT);
    
    if ($latitude === false || $longitude === false) {
        throw new Exception('Invalid latitude or longitude values');
    }
    
    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        throw new Exception('Latitude must be between -90 and 90, longitude between -180 and 180');
    }
    
    $field_worker_id = $_SESSION['user_id'] ?? $_SESSION['field_worker_id'];
    
    if (!$field_worker_id) {
        throw new Exception('Field worker ID not found in session');
    }
    
    // Check if location record exists
    $check_query = "SELECT field_worker_id FROM field_worker_locations WHERE field_worker_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "i", $field_worker_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        // Update existing record
        $query = "UPDATE field_worker_locations SET 
                  latitude = ?, 
                  longitude = ?, 
                  status = ?, 
                  current_task_id = ?, 
                  last_updated = NOW() 
                  WHERE field_worker_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ddsii", $latitude, $longitude, $status, $current_task_id, $field_worker_id);
    } else {
        // Insert new record
        $query = "INSERT INTO field_worker_locations 
                  (field_worker_id, latitude, longitude, status, current_task_id, last_updated) 
                  VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iddsi", $field_worker_id, $latitude, $longitude, $status, $current_task_id);
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to update location: " . mysqli_error($conn));
    }
    
    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'success' => true,
        'message' => 'Location updated successfully',
        'field_worker_id' => $field_worker_id,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'status' => $status,
        'current_task_id' => $current_task_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
