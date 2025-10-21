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

    // Get all users from the database - updated to match actual table structure
    $query = "SELECT id, COALESCE(username, name) as username, email, role, is_active, created_at FROM users ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    if ($result) {
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = [
                'id' => $row['id'],
                'username' => htmlspecialchars($row['username'] ?: 'No Username'),
                'email' => htmlspecialchars($row['email']),
                'role' => $row['role'],
                'is_active' => $row['is_active'],
                'created_at' => $row['created_at']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'users' => $users,
            'total' => count($users),
            'debug' => [
                'query_executed' => true,
                'users_found' => count($users),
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
    error_log("Error fetching users: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching users: ' . $e->getMessage(),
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
