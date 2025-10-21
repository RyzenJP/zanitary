<?php
header('Content-Type: application/json');
require_once '../db.php';

try {
    $quarter = $_GET['quarter'] ?? '';
    $year = $_GET['year'] ?? date('Y');
    
    // Build the query
    $query = "SELECT * FROM fhsis_reports WHERE 1=1";
    $params = [];
    $types = '';
    
    if (!empty($quarter)) {
        $query .= " AND quarter = ?";
        $params[] = $quarter;
        $types .= 's';
    }
    
    if (!empty($year)) {
        $query .= " AND year = ?";
        $params[] = $year;
        $types .= 'i';
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reports = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'reports' => $reports
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
