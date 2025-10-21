<?php
// Get FHSIS Reports for Current User
session_start();
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['username'])) {
        throw new Exception('User not logged in. Please log in again.');
    }

    // Include database connection
    include('db.php');
    
    // Get reports for the current user
    $username = $_SESSION['username'];
    $sql = "SELECT id, quarter, year, projected_population, projected_households, 
                   basic_water_supply_total, basic_water_supply_percentage,
                   safe_drinking_water_total, safe_drinking_water_percentage,
                   basic_sanitation_total, basic_sanitation_percentage,
                   safe_sanitation_total, safe_sanitation_percentage,
                   municipality, province, status, created_at
            FROM fhsis_reports 
            WHERE submitted_by = ?
            ORDER BY created_at DESC
            LIMIT 10";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $reports[] = [
            'id' => $row['id'],
            'quarter' => $row['quarter'],
            'year' => (int)$row['year'],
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
            'municipality' => $row['municipality'] ?? '',
            'province' => $row['province'] ?? '',
            'status' => $row['status'] ?? 'pending',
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
