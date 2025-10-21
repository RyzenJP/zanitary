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

try {
    $field_worker_id = $_SESSION['user_id'] ?? $_SESSION['field_worker_id'];
    
    if (!$field_worker_id) {
        throw new Exception('Field worker ID not found in session');
    }
    
    // Query to get tasks assigned to this field worker
    $query = "
        SELECT 
            st.task_id,
            st.task_description,
            st.task_status,
            st.assigned_date,
            st.due_date,
            st.completed_date,
            l.location_name,
            l.address
        FROM sanitation_task st
        LEFT JOIN location l ON st.location_id = l.location_id
        WHERE st.field_worker = ?
        AND st.task_status IN ('Pending', 'In Progress')
        ORDER BY st.assigned_date DESC
    ";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $field_worker_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $tasks = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $tasks[] = [
            'task_id' => (int)$row['task_id'],
            'task_description' => htmlspecialchars($row['task_description']),
            'task_status' => $row['task_status'],
            'assigned_date' => $row['assigned_date'],
            'due_date' => $row['due_date'],
            'completed_date' => $row['completed_date'],
            'location_name' => htmlspecialchars($row['location_name']),
            'address' => htmlspecialchars($row['address'])
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'success' => true,
        'tasks' => $tasks,
        'count' => count($tasks),
        'field_worker_id' => $field_worker_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
