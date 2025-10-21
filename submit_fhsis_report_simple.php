<?php
// Simple FHSIS Report submission - minimal version for testing
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header immediately
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        throw new Exception('User not logged in. Please log in again.');
    }

    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Include database connection
    if (!file_exists('db.php')) {
        throw new Exception('Database configuration file not found');
    }
    
    include 'db.php';
    
    // Check database connection
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception('Database connection failed: ' . ($conn->connect_error ?? 'Unknown error'));
    }

    // Validate required fields
    $required_fields = ['quarter', 'year', 'projected_population', 'projected_households'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Please fill in all required fields. Missing: " . $field);
        }
    }

    // Check if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
    if (!$table_check || $table_check->num_rows == 0) {
        throw new Exception("FHSIS Reports table does not exist. Please run create_fhsis_table.php first.");
    }

    // Insert report into database - FIXED: Correct parameter count
    $stmt = $conn->prepare("
        INSERT INTO fhsis_reports (
            quarter, year, projected_population, projected_households,
            basic_water_supply_total, basic_water_supply_percentage,
            level1_water_total, level1_water_percentage,
            level2_water_total, level2_water_percentage,
            level3_water_total, level3_water_percentage,
            safe_drinking_water_total, safe_drinking_water_percentage,
            basic_sanitation_total, basic_sanitation_percentage,
            septic_tank_total, septic_tank_percentage,
            sewer_system_total, sewer_system_percentage,
            vip_latrine_total, vip_latrine_percentage,
            safe_sanitation_total, safe_sanitation_percentage,
            solid_waste_total, solid_waste_percentage,
            complete_sanitation_total, complete_sanitation_percentage,
            total_barangays, zod_barangays, zod_barangays_percentage,
            total_municipalities, zod_municipalities, zod_municipalities_percentage,
            submitted_by, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");

    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }

    // FIXED: Correct parameter types and count (36 parameters + NOW() = 37 total)
    $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii", 
        $_POST['quarter'],
        $_POST['year'],
        $_POST['projected_population'],
        $_POST['projected_households'],
        $_POST['basic_water_supply_total'],
        $_POST['basic_water_supply_percentage'],
        $_POST['level1_water_total'],
        $_POST['level1_water_percentage'],
        $_POST['level2_water_total'],
        $_POST['level2_water_percentage'],
        $_POST['level3_water_total'],
        $_POST['level3_water_percentage'],
        $_POST['safe_drinking_water_total'],
        $_POST['safe_drinking_water_percentage'],
        $_POST['basic_sanitation_total'],
        $_POST['basic_sanitation_percentage'],
        $_POST['septic_tank_total'],
        $_POST['septic_tank_percentage'],
        $_POST['sewer_system_total'],
        $_POST['sewer_system_percentage'],
        $_POST['vip_latrine_total'],
        $_POST['vip_latrine_percentage'],
        $_POST['safe_sanitation_total'],
        $_POST['safe_sanitation_percentage'],
        $_POST['solid_waste_total'],
        $_POST['solid_waste_percentage'],
        $_POST['complete_sanitation_total'],
        $_POST['complete_sanitation_percentage'],
        $_POST['total_barangays'],
        $_POST['zod_barangays'],
        $_POST['zod_barangays_percentage'],
        $_POST['total_municipalities'],
        $_POST['zod_municipalities'],
        $_POST['zod_municipalities_percentage'],
        $_SESSION['username'],
        'pending'
    );

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'FHSIS Report submitted successfully!',
            'id' => $stmt->insert_id
        ]);
    } else {
        throw new Exception("Error executing statement: " . $stmt->error);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

exit;
?>
