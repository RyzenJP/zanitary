<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['client_id']) && !isset($_SESSION['username'])) {
    http_response_code(401);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$user_id = $_SESSION['client_id'] ?? $_SESSION['username'];
$user_type = isset($_SESSION['client_id']) ? 'client' : 'admin';

try {
    if ($user_type === 'client') {
        // Get client notifications
        $sql = "SELECT id, title, message, type, is_read, created_at 
                FROM notifications 
                WHERE client_id = ? 
                ORDER BY created_at DESC 
                LIMIT 10";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        // Get admin notifications (all concerns)
        $sql = "SELECT id, title, message, type, is_read, created_at 
                FROM notifications 
                WHERE type = 'concern' 
                ORDER BY created_at DESC 
                LIMIT 10";
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Format timestamps
    foreach ($notifications as &$notification) {
        $notification['formatted_time'] = date('M d, Y h:i A', strtotime($notification['created_at']));
        $notification['time_ago'] = getTimeAgo($notification['created_at']);
    }
    
    // Get unread count
    if ($user_type === 'client') {
        $count_sql = "SELECT COUNT(*) as count FROM notifications WHERE client_id = ? AND is_read = 0";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param("i", $user_id);
    } else {
        $count_sql = "SELECT COUNT(*) as count FROM notifications WHERE type = 'concern' AND is_read = 0";
        $count_stmt = $conn->prepare($count_sql);
    }
    
    $count_stmt->execute();
    $unread_count = $count_stmt->get_result()->fetch_assoc()['count'];
    $count_stmt->close();
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unread_count
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error fetching notifications']);
}

$conn->close();

function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'Just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        $months = floor($time / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    }
}
?>