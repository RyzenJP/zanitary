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

try {
    $admin_id = $_SESSION['user_id'];
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $unread_only = isset($_GET['unread_only']) ? $_GET['unread_only'] === 'true' : false;
    
    // Build query
    $where_clause = "";
    if ($unread_only) {
        $where_clause = "WHERE n.is_read = FALSE";
    }
    
    $query = "
        SELECT 
            n.id,
            n.notification_type,
            n.title,
            n.message,
            n.data,
            n.is_read,
            n.created_at,
            n.read_at,
            u.username as created_by_username,
            u.name as created_by_name
        FROM notifications n
        LEFT JOIN users u ON n.created_by = u.id
        $where_clause
        ORDER BY n.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notification = [
            'id' => (int)$row['id'],
            'type' => $row['notification_type'],
            'title' => $row['title'],
            'message' => $row['message'],
            'data' => $row['data'] ? json_decode($row['data'], true) : null,
            'is_read' => (bool)$row['is_read'],
            'created_at' => $row['created_at'],
            'read_at' => $row['read_at'],
            'created_by' => [
                'username' => $row['created_by_username'],
                'name' => $row['created_by_name']
            ]
        ];
        $notifications[] = $notification;
    }
    $stmt->close();
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM notifications";
    if ($unread_only) {
        $count_query .= " WHERE is_read = FALSE";
    }
    $count_result = $conn->query($count_query);
    $total_count = $count_result->fetch_assoc()['total'];
    
    // Get unread count
    $unread_result = $conn->query("SELECT COUNT(*) as unread_count FROM notifications WHERE is_read = FALSE");
    $unread_count = $unread_result->fetch_assoc()['unread_count'];
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'pagination' => [
            'total' => (int)$total_count,
            'unread' => (int)$unread_count,
            'limit' => $limit,
            'offset' => $offset
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

$conn->close();
?>














