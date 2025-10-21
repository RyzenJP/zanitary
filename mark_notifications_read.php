<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['client_id']) && !isset($_SESSION['username'])) {
    http_response_code(401);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

$user_id = $_SESSION['client_id'] ?? $_SESSION['username'];
$user_type = isset($_SESSION['client_id']) ? 'client' : 'admin';

try {
    if (isset($_POST['notification_id'])) {
        // Mark specific notification as read
        $notification_id = intval($_POST['notification_id']);
        
        if ($user_type === 'client') {
            $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND client_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $notification_id, $user_id);
        } else {
            $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND type = 'concern'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $notification_id);
        }
        
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        
    } else {
        // Mark all notifications as read
        if ($user_type === 'client') {
            $sql = "UPDATE notifications SET is_read = 1 WHERE client_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
        } else {
            $sql = "UPDATE notifications SET is_read = 1 WHERE type = 'concern'";
            $stmt = $conn->prepare($sql);
        }
        
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating notifications']);
}

$conn->close();
?>
