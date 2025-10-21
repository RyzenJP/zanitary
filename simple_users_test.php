<?php
// Simple test without authentication
include('db.php');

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
                'users_found' => count($users)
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
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching users: ' . $e->getMessage(),
        'debug' => [
            'exception' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>
