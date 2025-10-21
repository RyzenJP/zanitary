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

// Validate required parameters
if (!isset($_GET['location_id']) || !is_numeric($_GET['location_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'location_id is required and must be numeric']);
    exit;
}

$location_id = (int)$_GET['location_id'];
$from_date = $_GET['from'] ?? null;
$to_date = $_GET['to'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = min(1000, max(1, (int)($_GET['per_page'] ?? 200)));
$offset = ($page - 1) * $per_page;

try {
    // Build the query with optional date filters
    $query = "SELECT recorded_datetime, tds_level, turbidity, ph_level 
              FROM sensor_data 
              WHERE location_id = ?";
    $params = [$location_id];
    $types = "i";
    
    if ($from_date) {
        $query .= " AND DATE(recorded_datetime) >= ?";
        $params[] = $from_date;
        $types .= "s";
    }
    
    if ($to_date) {
        $query .= " AND DATE(recorded_datetime) <= ?";
        $params[] = $to_date;
        $types .= "s";
    }
    
    $query .= " ORDER BY recorded_datetime ASC LIMIT ? OFFSET ?";
    $params[] = $per_page;
    $params[] = $offset;
    $types .= "ii";
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM sensor_data WHERE location_id = ?";
    if ($from_date) {
        $count_query .= " AND DATE(recorded_datetime) >= ?";
    }
    if ($to_date) {
        $count_query .= " AND DATE(recorded_datetime) <= ?";
    }
    
    $count_params = [$location_id];
    $count_types = "i";
    if ($from_date) {
        $count_params[] = $from_date;
        $count_types .= "s";
    }
    if ($to_date) {
        $count_params[] = $to_date;
        $count_types .= "s";
    }
    
    $count_stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($count_stmt, $count_types, ...$count_params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_count = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
    
    // Execute main query
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception("Database query failed: " . mysqli_error($conn));
    }
    
    $readings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $readings[] = [
            'recorded_datetime' => $row['recorded_datetime'],
            'tds_level' => $row['tds_level'] !== null ? (float)$row['tds_level'] : null,
            'turbidity' => $row['turbidity'] !== null ? (float)$row['turbidity'] : null,
            'ph_level' => $row['ph_level'] !== null ? (float)$row['ph_level'] : null
        ];
    }
    mysqli_stmt_close($stmt);
    
    // Calculate pagination info
    $total_pages = ceil($total_count / $per_page);
    
    $response = [
        'success' => true,
        'location_id' => $location_id,
        'readings' => $readings,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $per_page,
            'total_count' => (int)$total_count,
            'total_pages' => $total_pages,
            'has_next' => $page < $total_pages,
            'has_prev' => $page > 1
        ],
        'filters' => [
            'from_date' => $from_date,
            'to_date' => $to_date
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>
