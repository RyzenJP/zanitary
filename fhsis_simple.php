<?php
// FHSIS Report submission using MySQLi
session_start();

// Set JSON header immediately
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['username'])) {
        throw new Exception('User not logged in. Please log in again.');
    }

    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Got: ' . $_SERVER['REQUEST_METHOD']);
    }

    // Include database connection
    include('db.php');

    // Get form data
    $quarter = $_POST['quarter'] ?? '';
    $year = (int)($_POST['year'] ?? date('Y'));
    $municipality = $_POST['municipality'] ?? '';
    $province = $_POST['province'] ?? '';
    $projected_population = (int)($_POST['projected_population'] ?? 0);
    $projected_households = (int)($_POST['projected_households'] ?? 0);
    $basic_water_supply_total = (int)($_POST['basic_water_supply_total'] ?? 0);
    $basic_water_supply_percentage = (float)($_POST['basic_water_supply_percentage'] ?? 0);
    $level1_water_total = (int)($_POST['level1_water_total'] ?? 0);
    $level1_water_percentage = (float)($_POST['level1_water_percentage'] ?? 0);
    $level2_water_total = (int)($_POST['level2_water_total'] ?? 0);
    $level2_water_percentage = (float)($_POST['level2_water_percentage'] ?? 0);
    $level3_water_total = (int)($_POST['level3_water_total'] ?? 0);
    $level3_water_percentage = (float)($_POST['level3_water_percentage'] ?? 0);
    $safe_drinking_water_total = (int)($_POST['safe_drinking_water_total'] ?? 0);
    $safe_drinking_water_percentage = (float)($_POST['safe_drinking_water_percentage'] ?? 0);
    $basic_sanitation_total = (int)($_POST['basic_sanitation_total'] ?? 0);
    $basic_sanitation_percentage = (float)($_POST['basic_sanitation_percentage'] ?? 0);
    $safe_sanitation_total = (int)($_POST['safe_sanitation_total'] ?? 0);
    $safe_sanitation_percentage = (float)($_POST['safe_sanitation_percentage'] ?? 0);
    $solid_waste_total = (int)($_POST['solid_waste_total'] ?? 0);
    $solid_waste_percentage = (float)($_POST['solid_waste_percentage'] ?? 0);
    $complete_sanitation_total = (int)($_POST['complete_sanitation_total'] ?? 0);
    $complete_sanitation_percentage = (float)($_POST['complete_sanitation_percentage'] ?? 0);
    $total_barangays = (int)($_POST['total_barangays'] ?? 0);
    $zod_barangays = (int)($_POST['zod_barangays'] ?? 0);
    $zod_barangays_percentage = (float)($_POST['zod_barangays_percentage'] ?? 0);
    $total_municipalities = (int)($_POST['total_municipalities'] ?? 0);
    $zod_municipalities = (int)($_POST['zod_municipalities'] ?? 0);
    $zod_municipalities_percentage = (float)($_POST['zod_municipalities_percentage'] ?? 0);
    $submitted_by = $_SESSION['username'];
    $status = 'pending';

    // Escape strings for security
    $quarter = $conn->real_escape_string($quarter);
    $municipality = $conn->real_escape_string($municipality);
    $province = $conn->real_escape_string($province);
    $submitted_by = $conn->real_escape_string($submitted_by);

    // Build the SQL query using MySQLi
    $sql = "INSERT INTO fhsis_reports (
        quarter, year, municipality, province, projected_population, projected_households,
        basic_water_supply_total, basic_water_supply_percentage,
        level1_water_total, level1_water_percentage,
        level2_water_total, level2_water_percentage,
        level3_water_total, level3_water_percentage,
        safe_drinking_water_total, safe_drinking_water_percentage,
        basic_sanitation_total, basic_sanitation_percentage,
        safe_sanitation_total, safe_sanitation_percentage,
        solid_waste_total, solid_waste_percentage,
        complete_sanitation_total, complete_sanitation_percentage,
        total_barangays, zod_barangays, zod_barangays_percentage,
        total_municipalities, zod_municipalities, zod_municipalities_percentage,
        submitted_by, status, created_at
    ) VALUES (
        '$quarter', $year, '$municipality', '$province', $projected_population, $projected_households,
        $basic_water_supply_total, $basic_water_supply_percentage,
        $level1_water_total, $level1_water_percentage,
        $level2_water_total, $level2_water_percentage,
        $level3_water_total, $level3_water_percentage,
        $safe_drinking_water_total, $safe_drinking_water_percentage,
        $basic_sanitation_total, $basic_sanitation_percentage,
        $safe_sanitation_total, $safe_sanitation_percentage,
        $solid_waste_total, $solid_waste_percentage,
        $complete_sanitation_total, $complete_sanitation_percentage,
        $total_barangays, $zod_barangays, $zod_barangays_percentage,
        $total_municipalities, $zod_municipalities, $zod_municipalities_percentage,
        '$submitted_by', '$status', NOW()
    )";

    // Execute the query
    if ($conn->query($sql)) {
        echo json_encode([
            'success' => true, 
            'message' => 'FHSIS Report submitted successfully!',
            'id' => $conn->insert_id
        ]);
    } else {
        throw new Exception("Error executing query: " . $conn->error);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

exit;
?>

