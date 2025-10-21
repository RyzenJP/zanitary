<?php
session_start();

// Check if user is logged in and has admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access denied. Admin role required.']);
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
    // Get input data (support both JSON and form data)
    $input = [];
    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true);
    } else {
        $input = $_POST;
    }
    
    // Validate required fields
    $required_fields = ['location_id', 'assigned_to', 'task_description'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Missing required field: $field"]);
            exit;
        }
    }
    
    $location_id = (int)$input['location_id'];
    $assigned_to = (int)$input['assigned_to'];
    $task_description = trim($input['task_description']);
    $due_date = $input['due_date'] ?? null;
    $priority = $input['priority'] ?? 'medium';
    
    // Validate that the assigned field worker exists
    $worker_check_query = "SELECT field_worker_id FROM field_worker WHERE field_worker_id = ?";
    $worker_stmt = mysqli_prepare($conn, $worker_check_query);
    mysqli_stmt_bind_param($worker_stmt, "i", $assigned_to);
    mysqli_stmt_execute($worker_stmt);
    $worker_result = mysqli_stmt_get_result($worker_stmt);
    
    if (mysqli_num_rows($worker_result) === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid field worker ID']);
        exit;
    }
    mysqli_stmt_close($worker_stmt);
    
    // Validate that the location exists
    $location_check_query = "SELECT location_id FROM location WHERE location_id = ?";
    $location_stmt = mysqli_prepare($conn, $location_check_query);
    mysqli_stmt_bind_param($location_stmt, "i", $location_id);
    mysqli_stmt_execute($location_stmt);
    $location_result = mysqli_stmt_get_result($location_stmt);
    
    if (mysqli_num_rows($location_result) === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid location ID']);
        exit;
    }
    mysqli_stmt_close($location_stmt);
    
    // Insert the task
    $insert_query = "
        INSERT INTO sanitation_task (field_worker, location_id, task_description, task_status, assigned_date, due_date, priority)
        VALUES (?, ?, ?, 'Pending', CURDATE(), ?, ?)
    ";
    
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($insert_stmt, "iisss", $assigned_to, $location_id, $task_description, $due_date, $priority);
    
    if (!mysqli_stmt_execute($insert_stmt)) {
        throw new Exception("Failed to create task: " . mysqli_stmt_error($insert_stmt));
    }
    
    $task_id = mysqli_insert_id($conn);
    mysqli_stmt_close($insert_stmt);
    
    // Create notification for the assigned field worker (if notifications table exists)
    try {
        $notification_query = "
            INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
            VALUES (?, ?, ?, 'task_assignment', 0, NOW())
        ";
        
        $notification_title = "New Task Assigned";
        $notification_message = "You have been assigned a new sanitation task: " . substr($task_description, 0, 100) . "...";
        
        $notification_stmt = mysqli_prepare($conn, $notification_query);
        mysqli_stmt_bind_param($notification_stmt, "iss", $assigned_to, $notification_title, $notification_message);
        mysqli_stmt_execute($notification_stmt);
        mysqli_stmt_close($notification_stmt);
    } catch (Exception $e) {
        // Notifications table might not exist, ignore this error
        // Log it for debugging if needed
    }
    
    $response = [
        'success' => true,
        'task_id' => $task_id,
        'message' => 'Task created successfully',
        'task' => [
            'task_id' => $task_id,
            'field_worker' => $assigned_to,
            'location_id' => $location_id,
            'task_description' => htmlspecialchars($task_description),
            'task_status' => 'Pending',
            'assigned_date' => date('Y-m-d'),
            'due_date' => $due_date,
            'priority' => $priority
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>
