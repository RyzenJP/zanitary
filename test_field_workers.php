<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Set JSON header
header('Content-Type: application/json');

// Test field worker fetching
$field_workers = [];
$workerMapJs = [];

// Get field workers from users table
$query = "SELECT id, username, email, created_at, 'users' as source FROM users WHERE role = 'field_worker' AND is_active = 1 ORDER BY username";
$result = $conn->query($query);

if ($result) {
    if ($result->num_rows > 0) {
        while ($worker = $result->fetch_assoc()) {
            $field_workers[] = $worker;
            $workerMapJs[$worker['id']] = $worker['username'];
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
                $workerMapJs[$worker['id']] = $worker['username'];
            }
        }
    }
    $result2->free();
}

$response = [
    'field_workers' => $field_workers,
    'field_workers_count' => count($field_workers),
    'worker_map' => $workerMapJs,
    'database_connection' => $conn->connect_error ? 'Failed' : 'Success',
    'users_table_count' => 0,
    'field_worker_table_count' => 0
];

// Get counts from each table
$users_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'field_worker' AND is_active = 1");
if ($users_count) {
    $response['users_table_count'] = $users_count->fetch_assoc()['count'];
}

$field_worker_count = $conn->query("SELECT COUNT(*) as count FROM field_worker");
if ($field_worker_count) {
    $response['field_worker_table_count'] = $field_worker_count->fetch_assoc()['count'];
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
