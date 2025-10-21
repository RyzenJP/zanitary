<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Set JSON header
header('Content-Type: application/json');

// Test authentication
$auth_test = [
    'session_username' => $_SESSION['username'] ?? 'Not set',
    'session_role' => $_SESSION['role'] ?? 'Not set',
    'is_authenticated' => isset($_SESSION['username']) && $_SESSION['role'] === 'admin'
];

// Test field worker fetching
$field_workers = [];

// Get field workers from users table
$query = "SELECT id, username, email, created_at, 'users' as source FROM users WHERE role = 'field_worker' AND is_active = 1 ORDER BY username";
$result = $conn->query($query);

if ($result) {
    if ($result->num_rows > 0) {
        while ($worker = $result->fetch_assoc()) {
            $field_workers[] = $worker;
        }
    }
    $result->free();
}

// Also get field workers from field_worker table
$query2 = "SELECT field_worker_id as id, username, email, '' as created_at, 'field_worker_table' as source FROM field_worker ORDER BY username";
$result2 = $conn->query($query2);

if ($result2) {
    if ($result2->num_rows > 0) {
        while ($worker = $result2->fetch_assoc()) {
            // Check if this worker is already in the list (avoid duplicates)
            $exists = false;
            foreach ($field_workers as $existing) {
                if ($existing['id'] == $worker['id']) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $field_workers[] = $worker;
            }
        }
    }
    $result2->free();
}

$response = [
    'auth_test' => $auth_test,
    'field_workers' => $field_workers,
    'field_workers_count' => count($field_workers),
    'database_connection' => $conn->connect_error ? 'Failed' : 'Success'
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>
