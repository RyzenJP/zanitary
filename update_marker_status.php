<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'] ?? null;

// Check if user has permission to update markers
if ($role !== 'admin' && $role !== 'superadmin' && $role !== 'fieldworker') {
    echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get and validate input data
$marker_id = filter_var($_POST['marker_id'] ?? '', FILTER_VALIDATE_INT);
$status = filter_var($_POST['status'] ?? '', FILTER_SANITIZE_STRING);
$scheduled_date = filter_var($_POST['scheduled_date'] ?? '', FILTER_SANITIZE_STRING);
$remarks = filter_var($_POST['remarks'] ?? '', FILTER_SANITIZE_STRING);

// Validate required fields
if (!$marker_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// Validate status
$valid_statuses = ['pending', 'in-progress', 'completed'];
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

try {
    // Check if marker exists and user has permission to update it
    $check_query = "SELECT id, field_worker_id FROM markers WHERE id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("i", $marker_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Marker not found']);
        exit();
    }
    
    $marker = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Field workers can only update their own assigned markers
    if ($role === 'fieldworker' && $marker['field_worker_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'You can only update markers assigned to you']);
        exit();
    }
    
    // Prepare update query
    $update_query = "UPDATE markers SET status = ?, scheduled_date = ?, remarks = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    
    // Handle NULL for scheduled_date if empty
    $scheduled_date_val = !empty($scheduled_date) ? $scheduled_date : NULL;
    
    $update_stmt->bind_param("sssi", $status, $scheduled_date_val, $remarks, $marker_id);
    
    if ($update_stmt->execute()) {
        // Log the update
        $log_query = "INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_query);
        $log_reason = "Status updated via map interface";
        $log_stmt->bind_param("iisss", $marker_id, $user_id, $marker['status'], $status, $log_reason);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Marker status updated successfully',
            'marker_id' => $marker_id,
            'new_status' => $status
        ]);
    } else {
        throw new Exception('Failed to update marker: ' . $update_stmt->error);
    }
    
    $update_stmt->close();
    
} catch (Exception $e) {
    error_log("Error updating marker status: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
exit();
?>