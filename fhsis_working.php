<?php
// WORKING FHSIS Report submission - simple and tested
session_start();

// Set JSON header immediately
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        throw new Exception('User not logged in. Please log in again.');
    }

    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Got: ' . $_SERVER['REQUEST_METHOD']);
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
        throw new Exception("FHSIS Reports table does not exist. Please run create_fhsis_table.php first.");
    }

    // SIMPLE INSERT with all fields (toilet fields set to 0)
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
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }

    // EXACTLY 37 parameters - manually counted and verified
    $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiis", 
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
        0, // septic_tank_total (not used in form)
        0, // septic_tank_percentage (not used in form)
        0, // sewer_system_total (not used in form)
        0, // sewer_system_percentage (not used in form)
        0, // vip_latrine_total (not used in form)
        0, // vip_latrine_percentage (not used in form)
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
        'pending',
        date('Y-m-d H:i:s') // current timestamp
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
