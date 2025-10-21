<?php
include 'db.php';

echo "<h2>Simple FHSIS Report Test</h2>";

// Test if we can connect to the database
if ($conn->connect_error) {
    die("Connection failed: " . $conn->error);
}
echo "<p style='color: green;'>✅ Database connection successful</p>";

// Check if table exists
$table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
if ($table_check && $table_check->num_rows > 0) {
    echo "<p style='color: green;'>✅ FHSIS Reports table exists</p>";
} else {
    echo "<p style='color: red;'>❌ FHSIS Reports table does not exist</p>";
    echo "<p>Please run <a href='create_fhsis_table.php'>create_fhsis_table.php</a> first</p>";
    exit;
}

// Test the exact SQL that the function uses
echo "<h3>Testing SQL Statement</h3>";

$test_sql = "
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
";

$stmt = $conn->prepare($test_sql);
if ($stmt) {
    echo "<p style='color: green;'>✅ Prepare statement successful</p>";
    
    // Test with sample data
    $test_data = [
        'Q1', 2024, 1000, 200,
        150, 75.00,
        50, 25.00,
        30, 15.00,
        20, 10.00,
        180, 90.00,
        160, 80.00,
        40, 20.00,
        30, 15.00,
        20, 10.00,
        200, 100.00,
        180, 90.00,
        10, 5.00,
        5, 2.50,
        'test_user', 'pending'
    ];
    
    $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii", ...$test_data);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✅ Test insert successful! ID: " . $stmt->insert_id . "</p>";
        
        // Clean up test data
        $conn->query("DELETE FROM fhsis_reports WHERE id = " . $stmt->insert_id);
        echo "<p style='color: blue;'>ℹ️ Test data cleaned up</p>";
    } else {
        echo "<p style='color: red;'>❌ Test insert failed: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
} else {
    echo "<p style='color: red;'>❌ Prepare statement failed: " . $conn->error . "</p>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Return to Dashboard</a></p>";
?>
