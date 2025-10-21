<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'error' => 'Access denied - not authenticated']);
    exit();
}

// This endpoint can be accessed by admin and potentially other roles for viewing worker lists
header('Content-Type: application/json');
include '../db.php';

try {
    // Get all active field workers
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.name as fullname,
            u.phone,
            u.is_active,
            u.created_at as worker_since,
            COUNT(m.id) as total_assignments,
            SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) as completed_assignments
        FROM users u
        LEFT JOIN markers m ON u.id = m.field_worker_id
        WHERE u.role = 'field_worker'
        GROUP BY u.id
        ORDER BY u.name ASC, u.username ASC
    ");
    
    $stmt->execute();
    $result = $stmt->get_result();
    $workers = [];
    
    while ($row = $result->fetch_assoc()) {
        $workers[] = [
            'id' => $row['id'],
            'username' => $row['username'],
            'email' => $row['email'],
            'fullname' => $row['fullname'] ?: $row['username'],
            'phone' => $row['phone'],
            'is_active' => (bool)$row['is_active'],
            'permission_level' => 'standard',
            'notes' => '',
            'worker_since' => $row['worker_since'],
            'total_assignments' => (int)$row['total_assignments'],
            'completed_assignments' => (int)$row['completed_assignments'],
            'completion_rate' => $row['total_assignments'] > 0 ? 
                round(($row['completed_assignments'] / $row['total_assignments']) * 100, 1) : 0
        ];
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'workers' => $workers,
        'total_count' => count($workers)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>

