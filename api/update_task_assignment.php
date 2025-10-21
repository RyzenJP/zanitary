<?php
header('Content-Type: application/json');
include '../db.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Get POST data
    $taskId = $_POST['task_id'] ?? null;
    $fieldWorkerId = $_POST['field_worker_id'] ?? null;
    
    if (!$taskId) {
        throw new Exception("Task ID is required");
    }
    
    // Update the task assignment
    $query = "
        UPDATE sanitation_task 
        SET 
            field_worker_id = ?,
            updated_at = NOW()
        WHERE id = ?
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $fieldWorkerId, $taskId);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update task assignment: " . $stmt->error);
    }
    
    if ($stmt->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Task assignment updated successfully',
            'task_id' => $taskId,
            'field_worker_id' => $fieldWorkerId
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'No changes made to task assignment'
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
