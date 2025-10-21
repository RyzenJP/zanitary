<?php
// Get FHSIS Reports for Super Admin Dashboard
session_start();
header('Content-Type: application/json');

try {
    // Check if user is logged in and is super admin
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        throw new Exception('User not logged in. Please log in again.');
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'fhsis_super_admin') {
        throw new Exception('Access denied. Super admin privileges required.');
    }

    // Include database connection
    include 'db.php';
    
    // Check database connection
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception('Database connection failed: ' . ($conn->connect_error ?? 'Unknown error'));
    }

    // Check if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
    if (!$table_check || $table_check->num_rows == 0) {
        throw new Exception("FHSIS Reports table does not exist.");
    }

    // Get limit parameter (for recent reports)
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    
    // Build the query with user name join
    $sql = "SELECT f.id, f.quarter, f.year, f.projected_population, f.projected_households, 
                   f.basic_water_supply_total, f.basic_water_supply_percentage,
                   f.safe_drinking_water_total, f.safe_drinking_water_percentage,
                   f.basic_sanitation_total, f.basic_sanitation_percentage,
                   f.safe_sanitation_total, f.safe_sanitation_percentage,
                   f.submitted_by, f.status, f.created_at,
                   COALESCE(u.name, u.username, f.submitted_by) as submitter_name
            FROM fhsis_reports f
            LEFT JOIN users u ON f.submitted_by = u.username
            ORDER BY f.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . $limit;
    }

    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception("Error executing query: " . $conn->error);
    }

    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $reports[] = [
            'id' => $row['id'],
            'quarter' => $row['quarter'],
            'year' => $row['year'],
            'projected_population' => (int)$row['projected_population'],
            'projected_households' => (int)$row['projected_households'],
            'basic_water_supply_total' => (int)$row['basic_water_supply_total'],
            'basic_water_supply_percentage' => (float)$row['basic_water_supply_percentage'],
            'safe_drinking_water_total' => (int)$row['safe_drinking_water_total'],
            'safe_drinking_water_percentage' => (float)$row['safe_drinking_water_percentage'],
            'basic_sanitation_total' => (int)$row['basic_sanitation_total'],
            'basic_sanitation_percentage' => (float)$row['basic_sanitation_percentage'],
            'safe_sanitation_total' => (int)$row['safe_sanitation_total'],
            'safe_sanitation_percentage' => (float)$row['safe_sanitation_percentage'],
            'submitted_by' => $row['submitted_by'],
            'submitter_name' => $row['submitter_name'],
            'status' => $row['status'],
            'created_at' => $row['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'reports' => $reports,
        'count' => count($reports)
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

exit;
?>
