<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    // Get field workers from users table
    $query = "SELECT id, name as full_name, bio as phone, is_active as status FROM users WHERE role = 'field_worker' AND is_active = 1 ORDER BY name";
    $result = $conn->query($query);
    
    $field_workers = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $field_workers[] = [
                'id' => $row['id'],
                'full_name' => $row['full_name'],
                'phone' => $row['phone'],
                'status' => $row['status'] ? 'active' : 'inactive'
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'field_workers' => $field_workers
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>