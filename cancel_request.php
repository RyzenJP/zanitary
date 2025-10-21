<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['client_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $request_id = $input['request_id'] ?? 0;
    $client_id = $_SESSION['client_id'];
    
    if (!$request_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
        exit();
    }
    
    try {
        // Check if request belongs to client and is cancellable
        $checkSql = "SELECT status FROM appointments WHERE appointment_id = ? AND client_id = ?";
        $stmt = $conn->prepare($checkSql);
        $stmt->bind_param("ii", $request_id, $client_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Request not found']);
            exit();
        }
        
        $request = $result->fetch_assoc();
        
        // Check if request can be cancelled
        if ($request['status'] === 'completed' || $request['status'] === 'cancelled') {
            echo json_encode(['success' => false, 'message' => 'Request cannot be cancelled']);
            exit();
        }
        
        // Update request status to cancelled
        $updateSql = "UPDATE appointments SET status = 'cancelled', updated_at = NOW() WHERE appointment_id = ? AND client_id = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("ii", $request_id, $client_id);
        
        if ($stmt->execute()) {
            // Create notification
            $notification_sql = "INSERT INTO notifications (client_id, title, message, type, created_at) 
                               VALUES (?, 'Request Cancelled', 'Your sanitation request has been cancelled successfully.', 'cancellation', NOW())";
            $notif_stmt = $conn->prepare($notification_sql);
            $notif_stmt->bind_param("i", $client_id);
            $notif_stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Request cancelled successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to cancel request']);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?> 