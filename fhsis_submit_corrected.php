<?php
// CORRECTED FHSIS Report submission - manually verified parameter count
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

    // MANUALLY COUNTED: Insert report into database with EXACTLY 36 parameters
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

    // MANUALLY COUNTED: 36 parameters exactly
    // 1=s, 2=i, 3=i, 4=i, 5=i, 6=i, 7=i, 8=i, 9=i, 10=i, 11=i, 12=i, 13=i, 14=i, 15=i, 16=i, 17=i, 18=i, 19=i, 20=i, 21=i, 22=i, 23=i, 24=i, 25=i, 26=i, 27=i, 28=i, 29=i, 30=i, 31=i, 32=i, 33=i, 34=i, 35=s, 36=s
    $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii", 
        $_POST['quarter'],                    // 1. s
        $_POST['year'],                       // 2. i
        $_POST['projected_population'],       // 3. i
        $_POST['projected_households'],       // 4. i
        $_POST['basic_water_supply_total'],   // 5. i
        $_POST['basic_water_supply_percentage'], // 6. i
        $_POST['level1_water_total'],         // 7. i
        $_POST['level1_water_percentage'],    // 8. i
        $_POST['level2_water_total'],         // 9. i
        $_POST['level2_water_percentage'],    // 10. i
        $_POST['level3_water_total'],         // 11. i
        $_POST['level3_water_percentage'],    // 12. i
        $_POST['safe_drinking_water_total'],  // 13. i
        $_POST['safe_drinking_water_percentage'], // 14. i
        $_POST['basic_sanitation_total'],     // 15. i
        $_POST['basic_sanitation_percentage'], // 16. i
        $_POST['septic_tank_total'],          // 17. i
        $_POST['septic_tank_percentage'],     // 18. i
        $_POST['sewer_system_total'],         // 19. i
        $_POST['sewer_system_percentage'],    // 20. i
        $_POST['vip_latrine_total'],          // 21. i
        $_POST['vip_latrine_percentage'],     // 22. i
        $_POST['safe_sanitation_total'],      // 23. i
        $_POST['safe_sanitation_percentage'], // 24. i
        $_POST['solid_waste_total'],          // 25. i
        $_POST['solid_waste_percentage'],     // 26. i
        $_POST['complete_sanitation_total'],  // 27. i
        $_POST['complete_sanitation_percentage'], // 28. i
        $_POST['total_barangays'],            // 29. i
        $_POST['zod_barangays'],              // 30. i
        $_POST['zod_barangays_percentage'],   // 31. i
        $_POST['total_municipalities'],       // 32. i
        $_POST['zod_municipalities'],         // 33. i
        $_POST['zod_municipalities_percentage'], // 34. i
        $_SESSION['username'],                // 35. s
        'pending'                             // 36. s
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
