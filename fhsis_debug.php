<?php
// DEBUG FHSIS Report submission - step by step debugging
session_start();

// Set JSON header immediately
header('Content-Type: application/json');

try {
    // Debug: Log what we received
    error_log("FHSIS Request Method: " . $_SERVER['REQUEST_METHOD']);
    error_log("FHSIS POST Data: " . print_r($_POST, true));
    error_log("FHSIS Session: " . print_r($_SESSION, true));
    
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

    // DEBUG: Let's count the parameters step by step
    $sql = "INSERT INTO fhsis_reports (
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
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $question_marks = substr_count($sql, '?');
    error_log("SQL Question marks count: " . $question_marks);

    // Prepare the statement
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }

    // DEBUG: Let's build the bind_param call step by step
    // FIXED: Now has exactly 36 characters to match 36 parameters
    $types = "siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii";
    $types_length = strlen($types);
    error_log("Types string: " . $types);
    error_log("Types length: " . $types_length);

    // Build the parameters array
    $bind_params = [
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
    ];

    $bind_params_count = count($bind_params);
    error_log("Bind parameters count: " . $bind_params_count);

    // Verify counts match
    if ($question_marks != $bind_params_count) {
        throw new Exception("Parameter count mismatch! SQL has {$question_marks} placeholders, but we have {$bind_params_count} parameters");
    }

    if ($types_length != $bind_params_count) {
        throw new Exception("Types string length mismatch! Types string has {$types_length} characters, but we have {$bind_params_count} parameters");
    }

    // Now bind the parameters
    $stmt->bind_param($types, ...$bind_params);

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
