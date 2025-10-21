<?php
session_start();

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'field_worker'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access denied. Admin or field worker role required.']);
    exit;
}

// Include database connection
require_once __DIR__ . '/../db.php';

// Set JSON header
header('Content-Type: application/json');

// Debug mode for local testing
$debug_mode = isset($_GET['debug']) && $_GET['debug'] == '1';

try {
    // Query to get latest sensor data for each location
    $query = "
        SELECT l.location_id AS id, l.location_name AS name, l.address, l.latitude, l.longitude,
               sd.tds_level, sd.turbidity, sd.ph_level, sd.recorded_datetime
        FROM location l
        LEFT JOIN (
            SELECT s.location_id, s.tds_level, s.turbidity, s.ph_level, s.recorded_datetime
            FROM sensor_data s
            INNER JOIN (
                SELECT location_id, MAX(recorded_datetime) AS max_dt
                FROM sensor_data
                GROUP BY location_id
            ) latest ON s.location_id = latest.location_id AND s.recorded_datetime = latest.max_dt
        ) sd ON sd.location_id = l.location_id
        WHERE l.latitude IS NOT NULL AND l.longitude IS NOT NULL
        ORDER BY l.location_name
    ";
    
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        throw new Exception("Database query failed: " . mysqli_error($conn));
    }
    
    $locations = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        // Compute status based on thresholds
        $tds_level = $row['tds_level'];
        $turbidity = $row['turbidity'];
        $status = 'no-data';
        
        if ($tds_level !== null && $turbidity !== null) {
            // TDS thresholds: SAFE = 500 ppm, WARN = 400 ppm
            // Turbidity thresholds: SAFE = 5 NTU, WARN = 3 NTU
            if ($tds_level > 500 || $turbidity > 5) {
                $status = 'unsafe';
            } elseif ($tds_level > 400 || $turbidity > 3) {
                $status = 'warning';
            } else {
                $status = 'safe';
            }
        }
        
        // Get active tasks for this location
        $task_query = "
            SELECT task_id, field_worker, task_description, task_status, 
                   assigned_date, completed_date
            FROM sanitation_task 
            WHERE location_id = ? AND task_status != 'Completed'
        ";
        
        $task_stmt = mysqli_prepare($conn, $task_query);
        mysqli_stmt_bind_param($task_stmt, "i", $row['id']);
        mysqli_stmt_execute($task_stmt);
        $task_result = mysqli_stmt_get_result($task_stmt);
        
        $tasks = [];
        while ($task_row = mysqli_fetch_assoc($task_result)) {
            $tasks[] = [
                'task_id' => $task_row['task_id'],
                'field_worker' => $task_row['field_worker'],
                'task_description' => htmlspecialchars($task_row['task_description']),
                'task_status' => $task_row['task_status'],
                'assigned_date' => $task_row['assigned_date'],
                'completed_date' => $task_row['completed_date']
            ];
        }
        mysqli_stmt_close($task_stmt);
        
        // Build location object
        $location = [
            'id' => (int)$row['id'],
            'name' => htmlspecialchars($row['name']),
            'address' => htmlspecialchars($row['address']),
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'tds_level' => $tds_level !== null ? (float)$tds_level : null,
            'turbidity' => $turbidity !== null ? (float)$turbidity : null,
            'ph_level' => $row['ph_level'] !== null ? (float)$row['ph_level'] : null,
            'recorded_datetime' => $row['recorded_datetime'],
            'status' => $status,
            'tasks' => $tasks
        ];
        
        $locations[] = $location;
    }
    
    // For field workers, filter to show only their assigned tasks
    if ($_SESSION['role'] === 'field_worker') {
        $field_worker_id = $_SESSION['user_id'] ?? null;
        
        if ($field_worker_id) {
            // Get locations where this field worker has tasks
            $assigned_query = "
                SELECT DISTINCT location_id 
                FROM sanitation_task 
                WHERE field_worker = ? AND task_status != 'Completed'
            ";
            
            $assigned_stmt = mysqli_prepare($conn, $assigned_query);
            mysqli_stmt_bind_param($assigned_stmt, "i", $field_worker_id);
            mysqli_stmt_execute($assigned_stmt);
            $assigned_result = mysqli_stmt_get_result($assigned_stmt);
            
            $assigned_locations = [];
            while ($assigned_row = mysqli_fetch_assoc($assigned_result)) {
                $assigned_locations[] = $assigned_row['location_id'];
            }
            mysqli_stmt_close($assigned_stmt);
            
            // Filter locations to show only assigned ones (but still show all water sources)
            foreach ($locations as &$location) {
                // Keep all water sources but highlight assigned ones
                $location['is_assigned'] = in_array($location['id'], $assigned_locations);
                
                // Filter tasks to show only this field worker's tasks
                $location['tasks'] = array_filter($location['tasks'], function($task) use ($field_worker_id) {
                    return $task['field_worker'] == $field_worker_id;
                });
            }
        }
    }
    
    // Return success response
    $response = [
        'success' => true,
        'role' => $_SESSION['role'],
        'locations' => $locations,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($debug_mode) {
        $response['debug'] = [
            'query' => $query,
            'total_locations' => count($locations)
        ];
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    $error_response = ['error' => 'Internal server error'];
    
    if ($debug_mode) {
        $error_response['debug'] = $e->getMessage();
    }
    
    echo json_encode($error_response);
}

mysqli_close($conn);
?>
