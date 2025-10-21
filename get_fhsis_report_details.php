<?php
// Get FHSIS Report Details for Super Admin Dashboard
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

    // Check if report ID is provided
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception('Report ID is required.');
    }

    $report_id = (int)$_GET['id'];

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

    // Get the specific report with user name join
    $stmt = $conn->prepare("SELECT f.*, COALESCE(u.name, u.username, f.submitted_by) as submitter_name 
                           FROM fhsis_reports f 
                           LEFT JOIN users u ON f.submitted_by = u.username 
                           WHERE f.id = ?");
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }

    $stmt->bind_param("i", $report_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Error executing query: " . $stmt->error);
    }

    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Report not found.");
    }

    $report = $result->fetch_assoc();

    // Format the report data
    $formatted_report = [
        'id' => (int)$report['id'],
        'quarter' => $report['quarter'],
        'year' => (int)$report['year'],
        'projected_population' => (int)$report['projected_population'],
        'projected_households' => (int)$report['projected_households'],
        'basic_water_supply_total' => (int)$report['basic_water_supply_total'],
        'basic_water_supply_percentage' => (float)$report['basic_water_supply_percentage'],
        'level1_water_total' => (int)$report['level1_water_total'],
        'level1_water_percentage' => (float)$report['level1_water_percentage'],
        'level2_water_total' => (int)$report['level2_water_total'],
        'level2_water_percentage' => (float)$report['level2_water_percentage'],
        'level3_water_total' => (int)$report['level3_water_total'],
        'level3_water_percentage' => (float)$report['level3_water_percentage'],
        'safe_drinking_water_total' => (int)$report['safe_drinking_water_total'],
        'safe_drinking_water_percentage' => (float)$report['safe_drinking_water_percentage'],
        'basic_sanitation_total' => (int)$report['basic_sanitation_total'],
        'basic_sanitation_percentage' => (float)$report['basic_sanitation_percentage'],
        'septic_tank_total' => (int)$report['septic_tank_total'],
        'septic_tank_percentage' => (float)$report['septic_tank_percentage'],
        'sewer_system_total' => (int)$report['sewer_system_total'],
        'sewer_system_percentage' => (float)$report['sewer_system_percentage'],
        'vip_latrine_total' => (int)$report['vip_latrine_total'],
        'vip_latrine_percentage' => (float)$report['vip_latrine_percentage'],
        'safe_sanitation_total' => (int)$report['safe_sanitation_total'],
        'safe_sanitation_percentage' => (float)$report['safe_sanitation_percentage'],
        'solid_waste_total' => (int)$report['solid_waste_total'],
        'solid_waste_percentage' => (float)$report['solid_waste_percentage'],
        'complete_sanitation_total' => (int)$report['complete_sanitation_total'],
        'complete_sanitation_percentage' => (float)$report['complete_sanitation_percentage'],
        'total_barangays' => (int)$report['total_barangays'],
        'zod_barangays' => (int)$report['zod_barangays'],
        'zod_barangays_percentage' => (float)$report['zod_barangays_percentage'],
        'total_municipalities' => (int)$report['total_municipalities'],
        'zod_municipalities' => (int)$report['zod_municipalities'],
        'zod_municipalities_percentage' => (float)$report['zod_municipalities_percentage'],
        'submitted_by' => $report['submitted_by'],
        'submitter_name' => $report['submitter_name'],
        'status' => $report['status'],
        'created_at' => $report['created_at']
    ];

    echo json_encode([
        'success' => true,
        'report' => $formatted_report
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

exit;
?>
