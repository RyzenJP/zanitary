<?php
// Suppress all output and errors to ensure clean JSON response
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

session_start();

// Clean any output buffer
ob_clean();

// Include database connection
include 'db.php';

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not logged in. Please log in again.']);
    exit;
}

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$username = $_SESSION['username'];
$response = ['success' => false, 'message' => ''];

try {
    // Debug: Log the POST data
    error_log("FHSIS Report POST data: " . print_r($_POST, true));
    
    // Check for any output that might have been generated
    $output = ob_get_contents();
    if (!empty($output)) {
        error_log("Unexpected output detected: " . $output);
        ob_clean();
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

    // Insert report into database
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
        $username,
        'pending'
    );

    if ($stmt->execute()) {
        error_log("FHSIS Report inserted successfully with ID: " . $stmt->insert_id);
        $response = ['success' => true, 'message' => 'FHSIS Report submitted successfully!'];
    } else {
        throw new Exception("Error executing statement: " . $stmt->error);
    }
    
} catch (Exception $e) {
    error_log("FHSIS Report Error: " . $e->getMessage());
    $response = ['success' => false, 'message' => $e->getMessage()];
}

// Final check for any output
$final_output = ob_get_contents();
if (!empty($final_output)) {
    error_log("Final output check - unexpected content: " . $final_output);
    ob_clean();
}

// Clean any remaining output and return JSON response
ob_end_clean();
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
