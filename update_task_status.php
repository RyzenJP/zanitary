<?php
session_start();
header('Content-Type: application/json');

// Function to create task status notification for admins
function createTaskStatusNotification($conn, $marker_id, $worker_id, $old_status, $new_status, $update_reason) {
    try {
        // Get worker information
        $worker_query = "SELECT username, name FROM users WHERE id = ?";
        $stmt = $conn->prepare($worker_query);
        $stmt->bind_param("i", $worker_id);
        $stmt->execute();
        $worker_result = $stmt->get_result();
        $worker = $worker_result->fetch_assoc();
        $stmt->close();
        
        // Get marker information
        $marker_query = "SELECT address, location_name FROM markers WHERE id = ?";
        $stmt = $conn->prepare($marker_query);
        $stmt->bind_param("i", $marker_id);
        $stmt->execute();
        $marker_result = $stmt->get_result();
        $marker = $marker_result->fetch_assoc();
        $stmt->close();
        
        $worker_name = $worker['name'] ?: $worker['username'];
        $location_name = $marker['address'] ?: $marker['location_name'] ?: "Location #$marker_id";
        
        // Create notification data
        $notification_data = json_encode([
            'marker_id' => $marker_id,
            'worker_id' => $worker_id,
            'worker_name' => $worker_name,
            'location_name' => $location_name,
            'old_status' => $old_status,
            'new_status' => $new_status,
            'update_reason' => $update_reason
        ]);
        
        // Create notification for all admins
        $title = "Task Status Updated";
        $message = "Field worker {$worker_name} updated task status from '{$old_status}' to '{$new_status}' at {$location_name}";
        
        try {
            $notification_query = "
                INSERT INTO notifications (user_id, type, title, message, created_at)
                VALUES (1, 'task_status_update', ?, ?, NOW())
            ";
            
            $stmt = $conn->prepare($notification_query);
            $stmt->bind_param("ss", $title, $message);
            $stmt->execute();
            $stmt->close();
        } catch (Exception $e) {
            // Log error but don't stop the process
            error_log("Notification creation failed: " . $e->getMessage());
        }
        
        // Also log in task_status_updates table
        $task_status_query = "
            INSERT INTO task_status_updates (marker_id, worker_id, old_status, new_status, update_reason)
            VALUES (?, ?, ?, ?, ?)
        ";
        $stmt = $conn->prepare($task_status_query);
        $stmt->bind_param("iisss", $marker_id, $worker_id, $old_status, $new_status, $update_reason);
        $stmt->execute();
        $stmt->close();
        
    } catch (Exception $e) {
        // Log error but don't fail the main operation
        error_log("Failed to create notification: " . $e->getMessage());
    }
}

// Check if user is logged in and is a field worker
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'field_worker') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please login as a field worker.'
    ]);
    exit();
}

include 'db.php';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

try {
    $worker_id = $_SESSION['user_id'];
    $task_id = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $remarks = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';
    $inspection_date = isset($_POST['inspection_date']) ? trim($_POST['inspection_date']) : date('Y-m-d');
    
    // Validate inputs
    if ($task_id <= 0) {
        throw new Exception('Invalid task ID.');
    }
    
    if (empty($status)) {
        throw new Exception('Status is required.');
    }
    
    // Validate status values
    $valid_statuses = ['pending', 'in-progress', 'completed'];
    if (!in_array($status, $valid_statuses)) {
        throw new Exception('Invalid status value.');
    }
    
    // Check if the task is assigned to this worker
    $check_query = "
        SELECT id, status, details, assigned_worker, field_worker_id 
        FROM markers 
        WHERE id = ? AND (assigned_worker = ? OR field_worker_id = ?)
    ";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("iii", $task_id, $worker_id, $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Task not found or you do not have permission to update this task.');
    }
    
    $task = $result->fetch_assoc();
    $stmt->close();
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Clean and validate remarks
        $clean_remarks = trim($remarks);
        if (empty($clean_remarks) || strlen($clean_remarks) < 3) {
            throw new Exception('Please provide meaningful remarks for this status update.');
        }
        
        // Update marker status with improved details formatting
        $update_query = "
            UPDATE markers 
            SET status = ?,
                scheduled_date = ?,
                details = CASE 
                    WHEN ? != '' THEN CONCAT(
                        COALESCE(NULLIF(details, ''), 'No previous details available.'),
                        '\n\n📝 Status Update - ', DATE_FORMAT(NOW(), '%M %d, %Y at %h:%i %p'),
                        '\n👤 Updated by: Field Worker',
                        '\n📊 New Status: ', UPPER(?),
                        '\n💬 Remarks: ', ?,
                        '\n' + REPEAT('-', 50)
                    )
                    ELSE details
                END,
                updated_at = NOW()
            WHERE id = ?
        ";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sssssi", $status, $inspection_date, $clean_remarks, $status, $clean_remarks, $task_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update task status: ' . $stmt->error);
        }
        $stmt->close();
        
        // Update or create sanitation_task record if exists
        $check_sanitation = "SELECT task_id FROM sanitation_task WHERE location_id = ? AND field_worker = ?";
        $stmt = $conn->prepare($check_sanitation);
        $stmt->bind_param("ii", $task_id, $worker_id);
        $stmt->execute();
        $sanitation_result = $stmt->get_result();
        
        if ($sanitation_result->num_rows > 0) {
            // Update existing sanitation_task
            $sanitation_task = $sanitation_result->fetch_assoc();
            $stmt->close();
            
            $update_sanitation = "
                UPDATE sanitation_task 
                SET task_status = CASE 
                        WHEN ? = 'pending' THEN 'Pending'
                        WHEN ? = 'in-progress' THEN 'In Progress'
                        WHEN ? = 'completed' THEN 'Completed'
                        ELSE task_status
                    END,
                    completed_date = CASE WHEN ? = 'completed' THEN CURDATE() ELSE completed_date END,
                    updated_at = NOW()
                WHERE task_id = ?
            ";
            $stmt = $conn->prepare($update_sanitation);
            $stmt->bind_param("ssssi", $status, $status, $status, $status, $sanitation_task['task_id']);
            $stmt->execute();
            $stmt->close();
        }
        
        // Log the update in marker_update_logs if table exists
        $log_query = "
            INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ";
        $stmt = $conn->prepare($log_query);
        $update_reason = !empty($remarks) ? $remarks : 'Status updated via field worker dashboard';
        $stmt->bind_param("iisss", $task_id, $worker_id, $task['status'], $status, $update_reason);
        $stmt->execute();
        $stmt->close();
        
        // Create notification for admins
        createTaskStatusNotification($conn, $task_id, $worker_id, $task['status'], $status, $update_reason);
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Task updated successfully!',
            'task_id' => $task_id,
            'new_status' => $status
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>


