<?php
include 'db.php';

echo "<h2>Testing FHSIS Reports Setup</h2>";

try {
    // Test database connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Check if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
    if ($table_check && $table_check->num_rows > 0) {
        echo "<p style='color: green;'>✅ FHSIS Reports table exists</p>";
        
        // Show table structure
        $structure = $conn->query("DESCRIBE fhsis_reports");
        if ($structure) {
            echo "<h3>Table Structure:</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
            while ($row = $structure->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['Field'] . "</td>";
                echo "<td>" . $row['Type'] . "</td>";
                echo "<td>" . $row['Null'] . "</td>";
                echo "<td>" . $row['Key'] . "</td>";
                echo "<td>" . $row['Default'] . "</td>";
                echo "<td>" . $row['Extra'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Test insert (without actually inserting)
        $test_stmt = $conn->prepare("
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
        
        if ($test_stmt) {
            echo "<p style='color: green;'>✅ Prepare statement successful</p>";
        } else {
            echo "<p style='color: red;'>❌ Prepare statement failed: " . $conn->error . "</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ FHSIS Reports table does not exist</p>";
        echo "<p>Please run <a href='create_fhsis_table.php'>create_fhsis_table.php</a> first</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Return to Dashboard</a></p>";
?>

