<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Admin role required.']);
    exit;
}

include '../db.php';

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
    if (!isset($input['marker_id']) || !is_numeric($input['marker_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'marker_id is required and must be numeric']);
        exit;
    }
    
    if (!isset($input['status']) || !in_array($input['status'], ['pending', 'in-progress', 'completed'])) {
        http_response_code(400);
        echo json_encode(['error' => 'status must be one of: pending, in-progress, completed']);
        exit;
    }
    
    $marker_id = (int)$input['marker_id'];
    $new_status = $input['status'];
    $admin_reason = $input['admin_reason'] ?? 'Status updated by admin';
    $admin_id = $_SESSION['user_id'];
    
    // Check if marker exists
    $check_query = "SELECT id, status, address, location_name FROM markers WHERE id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Marker not found']);
        exit;
    }
    
    $marker = $result->fetch_assoc();
    $old_status = $marker['status'];
    $stmt->close();
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Update marker status
        $update_query = "
            UPDATE markers 
            SET status = ?,
                details = CASE 
                    WHEN ? != '' THEN CONCAT(COALESCE(details, ''), '\n\n--- Admin Update on ', NOW(), ' ---\n', ?)
                    ELSE details
                END,
                updated_at = NOW()
            WHERE id = ?
        ";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sssi", $new_status, $admin_reason, $admin_reason, $marker_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update marker status: ' . $stmt->error);
        }
        $stmt->close();
        
        // Log the update
        $log_query = "
            INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ";
        $stmt = $conn->prepare($log_query);
        $stmt->bind_param("iisss", $marker_id, $admin_id, $old_status, $new_status, $admin_reason);
        $stmt->execute();
        $stmt->close();
        
        // Create notification for the field worker (if assigned)
        $worker_query = "SELECT assigned_worker, field_worker_id FROM markers WHERE id = ?";
        $stmt = $conn->prepare($worker_query);
        $stmt->bind_param("i", $marker_id);
        $stmt->execute();
        $worker_result = $stmt->get_result();
        $worker_data = $worker_result->fetch_assoc();
        $stmt->close();
        
        $field_worker_id = $worker_data['assigned_worker'] ?: $worker_data['field_worker_id'];
        
        if ($field_worker_id) {
            // Create notification for field worker
            $notification_data = json_encode([
                'marker_id' => $marker_id,
                'location_name' => $marker['address'] ?: $marker['location_name'],
                'old_status' => $old_status,
                'new_status' => $new_status,
                'admin_reason' => $admin_reason,
                'updated_by_admin' => true
            ]);
            
            try {
                $notification_query = "
                    INSERT INTO notifications (user_id, type, title, message, created_at)
                    VALUES (1, 'task_status_update', 'Task Status Updated by Admin', 
                            'Admin has updated your task status from \"{$old_status}\" to \"{$new_status}\" at {$marker['address']}', 
                            NOW())
                ";
                $stmt = $conn->prepare($notification_query);
                $stmt->execute();
                $stmt->close();
            } catch (Exception $e) {
                // Log error but don't stop the process
                error_log("Notification creation failed: " . $e->getMessage());
            }
        }
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Task status updated successfully',
            'data' => [
                'marker_id' => $marker_id,
                'old_status' => $old_status,
                'new_status' => $new_status,
                'admin_reason' => $admin_reason,
                'updated_by' => $_SESSION['username']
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


