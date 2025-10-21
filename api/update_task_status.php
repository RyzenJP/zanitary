<?php
session_start();

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'field_worker'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access denied. Admin or field worker role required.']);
    exit;
}

// Include database connection
require_once __DIR__ . '/../db.php';

// Set JSON header
header('Content-Type: application/json');

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

try {
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }
    
    // Validate required fields
    if (!isset($input['task_id']) || !is_numeric($input['task_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'task_id is required and must be numeric']);
        exit;
    }
    
    if (!isset($input['status']) || !in_array($input['status'], ['In Progress', 'Completed', 'Pending'])) {
        http_response_code(400);
        echo json_encode(['error' => 'status must be one of: In Progress, Completed, Pending']);
        exit;
    }
    
    $task_id = (int)$input['task_id'];
    $new_status = $input['status'];
    $user_role = $_SESSION['role'];
    
    // Check if task exists and user has permission to update it
    $check_query = "SELECT task_id, field_worker, task_status FROM sanitation_task WHERE task_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "i", $task_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Task not found']);
        exit;
    }
    
    $task_data = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);
    
    // Check permissions
    if ($user_role === 'field_worker') {
        // Get current field worker ID
        $field_worker_id = $_SESSION['field_worker_id'] ?? $_SESSION['user_id'] ?? null;
        
        if (!$field_worker_id || $task_data['field_worker'] != $field_worker_id) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only update tasks assigned to you']);
            exit;
        }
    }
    // Admin can update any task, no additional checks needed
    
    // Update the task status
    if ($new_status === 'Completed') {
        $update_query = "
            UPDATE sanitation_task 
            SET task_status = ?, completed_date = CURDATE() 
            WHERE task_id = ?
        ";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "si", $new_status, $task_id);
    } else {
        $update_query = "
            UPDATE sanitation_task 
            SET task_status = ?, completed_date = NULL 
            WHERE task_id = ?
        ";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "si", $new_status, $task_id);
    }
    
    if (!mysqli_stmt_execute($update_stmt)) {
        throw new Exception("Failed to update task: " . mysqli_stmt_error($update_stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($update_stmt);
    mysqli_stmt_close($update_stmt);
    
    if ($affected_rows === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'No changes made to task']);
        exit;
    }
    
    // Get updated task details
    $get_updated_query = "
        SELECT task_id, field_worker, location_id, task_description, task_status, 
               assigned_date, completed_date, priority
        FROM sanitation_task 
        WHERE task_id = ?
    ";
    
    $get_stmt = mysqli_prepare($conn, $get_updated_query);
    mysqli_stmt_bind_param($get_stmt, "i", $task_id);
    mysqli_stmt_execute($get_stmt);
    $updated_result = mysqli_stmt_get_result($get_stmt);
    $updated_task = mysqli_fetch_assoc($updated_result);
    mysqli_stmt_close($get_stmt);
    
    $response = [
        'success' => true,
        'message' => 'Task status updated successfully',
        'task' => [
            'task_id' => (int)$updated_task['task_id'],
            'field_worker' => (int)$updated_task['field_worker'],
            'location_id' => (int)$updated_task['location_id'],
            'task_description' => htmlspecialchars($updated_task['task_description']),
            'task_status' => $updated_task['task_status'],
            'assigned_date' => $updated_task['assigned_date'],
            'completed_date' => $updated_task['completed_date'],
            'priority' => $updated_task['priority']
        ],
        'previous_status' => $task_data['task_status'],
        'new_status' => $new_status,
        'updated_by' => [
            'role' => $user_role,
            'user_id' => $_SESSION['user_id'] ?? null
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>
