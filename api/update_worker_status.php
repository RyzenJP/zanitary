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

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $workerId = $input['worker_id'] ?? null;
    $status = $input['status'] ?? null;
    $startDate = $input['start_date'] ?? null;
    $dueDate = $input['due_date'] ?? null;
    $notes = $input['notes'] ?? '';
    
    if (!$workerId || !$status) {
        throw new Exception("Worker ID and status are required");
    }
    
    // Validate status values
    $validStatuses = ['pending', 'ongoing', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        throw new Exception("Invalid status value");
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update user status if it's an account status change
        if (in_array($status, ['active', 'inactive'])) {
            $userStatus = ($status === 'active') ? 1 : 0;
            $userStmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'field_worker'");
            $userStmt->bind_param("ii", $userStatus, $workerId);
            $userStmt->execute();
            
            if ($userStmt->affected_rows === 0) {
                throw new Exception("Worker not found or not updated");
            }
            $userStmt->close();
        }
        
        // Update marker assignments if dates are provided
        if ($startDate || $dueDate) {
            $updateFields = [];
            $params = [];
            $types = '';
            
            if ($startDate) {
                $updateFields[] = "start_date = ?";
                $params[] = $startDate;
                $types .= 's';
            }
            
            if ($dueDate) {
                $updateFields[] = "end_date = ?";
                $params[] = $dueDate;
                $types .= 's';
            }
            
            if ($status && in_array($status, ['pending', 'ongoing', 'completed'])) {
                $updateFields[] = "status = ?";
                $params[] = $status;
                $types .= 's';
            }
            
            if (!empty($updateFields)) {
                $params[] = $workerId;
                $types .= 'i';
                
                $markerStmt = $conn->prepare("
                    UPDATE markers 
                    SET " . implode(', ', $updateFields) . ", updated_at = NOW()
                    WHERE assigned_worker = ?
                ");
                $markerStmt->bind_param($types, ...$params);
                $markerStmt->execute();
                $markerStmt->close();
            }
        }
        
        // Log the status update
        $logStmt = $conn->prepare("
            INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) 
            SELECT m.id, ?, 'status_update', ?, ?, NOW()
            FROM markers m 
            WHERE m.assigned_worker = ? 
            LIMIT 1
        ");
        
        $logReason = json_encode([
            'action' => 'worker_status_update',
            'status' => $status,
            'start_date' => $startDate,
            'due_date' => $dueDate,
            'notes' => $notes
        ]);
        
        // Use admin user ID or worker ID for logging
        $adminId = $_SESSION['user_id'] ?? $workerId;
        $logStmt->bind_param("issi", $adminId, $status, $logReason, $workerId);
        $logStmt->execute();
        $logStmt->close();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Worker status updated successfully',
            'data' => [
                'worker_id' => $workerId,
                'status' => $status,
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'updated_at' => date('Y-m-d H:i:s')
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


