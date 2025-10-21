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
    
    $notification_ids = $input['notification_ids'] ?? [];
    $mark_all_read = $input['mark_all_read'] ?? false;
    
    if (empty($notification_ids) && !$mark_all_read) {
        http_response_code(400);
        echo json_encode(['error' => 'No notification IDs provided or mark_all_read not set']);
        exit;
    }
    
    if ($mark_all_read) {
        // Mark all notifications as read
        $query = "UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE is_read = FALSE";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => "Marked $affected_rows notifications as read",
            'affected_rows' => $affected_rows
        ]);
    } else {
        // Mark specific notifications as read
        $placeholders = str_repeat('?,', count($notification_ids) - 1) . '?';
        $query = "UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($query);
        
        // Bind parameters
        $types = str_repeat('i', count($notification_ids));
        $stmt->bind_param($types, ...$notification_ids);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => "Marked $affected_rows notifications as read",
            'affected_rows' => $affected_rows
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

$conn->close();
?>














