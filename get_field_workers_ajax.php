<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include('db.php');

// Simple admin check - check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Admin privileges required.',
        'debug' => [
            'session_user_id' => $_SESSION['user_id'] ?? 'not_set',
            'session_role' => $_SESSION['role'] ?? 'not_set',
            'session_username' => $_SESSION['username'] ?? 'not_set',
            'session_data' => $_SESSION
        ]
    ]);
    exit();
}

header('Content-Type: application/json');

try {
    // Check database connection
    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    // Check if users table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
    if ($tableCheck->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Users table does not exist.',
            'debug' => [
                'tables' => 'users table not found'
            ]
        ]);
        exit();
    }

    // Get all field workers from the database - simplified query without field_workers table
    $query = "SELECT 
                u.id, 
                COALESCE(NULLIF(u.name, ''), u.username) as name,
                u.email, 
                u.is_active, 
                u.created_at,
                'basic' as permission_level,
                '' as notes,
                (SELECT COUNT(*) FROM markers WHERE assigned_worker = u.id) as assigned_tasks
              FROM users u 
              WHERE u.role = 'field_worker' 
              ORDER BY name ASC";
    
    $result = $conn->query($query);

    if ($result) {
        $field_workers = [];
        while ($row = $result->fetch_assoc()) {
            $field_workers[] = [
                'id' => $row['id'],
                'name' => htmlspecialchars($row['name'] ?: 'No Name'),
                'email' => htmlspecialchars($row['email']),
                'is_active' => $row['is_active'],
                'created_at' => $row['created_at'],
                'permission_level' => $row['permission_level'],
                'notes' => htmlspecialchars($row['notes']),
                'assigned_tasks' => (int)$row['assigned_tasks']
            ];
        }

        echo json_encode([
            'success' => true,
            'field_workers' => $field_workers,
            'total' => count($field_workers),
            'debug' => [
                'query_executed' => true,
                'field_workers_found' => count($field_workers),
                'session_user_id' => $_SESSION['user_id'],
                'session_role' => $_SESSION['role']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $conn->error,
            'debug' => [
                'query' => $query,
                'error' => $conn->error
            ]
        ]);
    }
} catch (Exception $e) {
    error_log("Error fetching field workers: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching field workers: ' . $e->getMessage(),
        'debug' => [
            'exception' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'session_data' => $_SESSION
        ]
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>
