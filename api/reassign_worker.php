<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'error' => 'Access denied - admin only']);
    exit();
}

header('Content-Type: application/json');
include '../db.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception("Invalid JSON input");
    }
    
    $markerId = $input['marker_id'] ?? null;
    $newWorkerId = $input['new_worker_id'] ?? null;
    $reason = $input['reason'] ?? '';
    
    if (!$markerId || !$newWorkerId) {
        throw new Exception("Marker ID and new worker ID are required");
    }
    
    // Validate marker exists
    $markerStmt = $conn->prepare("SELECT id, address as location_name, assigned_worker as field_worker_id FROM markers WHERE id = ?");
    $markerStmt->bind_param("i", $markerId);
    $markerStmt->execute();
    $markerResult = $markerStmt->get_result();
    
    if ($markerResult->num_rows === 0) {
        throw new Exception("Marker not found");
    }
    
    $marker = $markerResult->fetch_assoc();
    $markerStmt->close();
    
    // Validate new worker exists and is active
    $workerStmt = $conn->prepare("SELECT id, username, name as fullname FROM users WHERE id = ? AND role = 'field_worker' AND is_active = 1");
    $workerStmt->bind_param("i", $newWorkerId);
    $workerStmt->execute();
    $workerResult = $workerStmt->get_result();
    
    if ($workerResult->num_rows === 0) {
        throw new Exception("Field worker not found or inactive");
    }
    
    $newWorker = $workerResult->fetch_assoc();
    $workerStmt->close();
    
    // Get current worker info for logging
    $currentWorkerId = $marker['field_worker_id'];
    $currentWorkerName = 'None';
    
    if ($currentWorkerId) {
        $currentWorkerStmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $currentWorkerStmt->bind_param("i", $currentWorkerId);
        $currentWorkerStmt->execute();
        $currentWorkerResult = $currentWorkerStmt->get_result();
        if ($currentWorkerResult->num_rows > 0) {
            $currentWorkerName = $currentWorkerResult->fetch_assoc()['username'];
        }
        $currentWorkerStmt->close();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update marker with new worker
        $updateStmt = $conn->prepare("UPDATE markers SET assigned_worker = ?, updated_at = NOW() WHERE id = ?");
        $updateStmt->bind_param("ii", $newWorkerId, $markerId);
        
        if (!$updateStmt->execute()) {
            throw new Exception("Failed to update marker assignment: " . $updateStmt->error);
        }
        $updateStmt->close();
        
        // Log the reassignment
        $logStmt = $conn->prepare("INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $oldStatusText = $currentWorkerId ? "Assigned to {$currentWorkerName}" : "Unassigned";
        $newStatusText = "Assigned to {$newWorker['username']}";
        $logDetails = json_encode([
            'previous_worker_id' => $currentWorkerId,
            'previous_worker_name' => $currentWorkerName,
            'new_worker_id' => $newWorkerId,
            'new_worker_name' => $newWorker['username'],
            'reason' => $reason,
            'location' => $marker['location_name']
        ]);
        $logStmt->bind_param("iisss", $markerId, $newWorkerId, $oldStatusText, $newStatusText, $logDetails);
        $logStmt->execute();
        $logStmt->close();
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Worker reassigned successfully',
            'data' => [
                'marker_id' => $markerId,
                'location_name' => $marker['location_name'],
                'previous_worker' => $currentWorkerName,
                'new_worker' => $newWorker['username'],
                'new_worker_fullname' => $newWorker['fullname']
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>

