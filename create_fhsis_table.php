<?php
include 'db.php';

echo "<h2>Creating FHSIS Reports Table</h2>";

try {
    // Check if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
    if ($table_check && $table_check->num_rows > 0) {
        echo "<p style='color: green;'>✅ FHSIS Reports table already exists!</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Creating FHSIS Reports table...</p>";
        
        // Create fhsis_reports table
        $create_table_sql = "
        CREATE TABLE fhsis_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            quarter VARCHAR(10) NOT NULL,
            year INT NOT NULL,
            projected_population INT NOT NULL,
            projected_households INT NOT NULL,
            
            -- Water Supply Services
            basic_water_supply_total INT NOT NULL,
            basic_water_supply_percentage DECIMAL(5,2) NOT NULL,
            level1_water_total INT NOT NULL,
            level1_water_percentage DECIMAL(5,2) NOT NULL,
            level2_water_total INT NOT NULL,
            level2_water_percentage DECIMAL(5,2) NOT NULL,
            level3_water_total INT NOT NULL,
            level3_water_percentage DECIMAL(5,2) NOT NULL,
            safe_drinking_water_total INT NOT NULL,
            safe_drinking_water_percentage DECIMAL(5,2) NOT NULL,
            
            -- Sanitation Services
            basic_sanitation_total INT NOT NULL,
            basic_sanitation_percentage DECIMAL(5,2) NOT NULL,
            septic_tank_total INT NOT NULL,
            septic_tank_percentage DECIMAL(5,2) NOT NULL,
            sewer_system_total INT NOT NULL,
            sewer_system_percentage DECIMAL(5,2) NOT NULL,
            vip_latrine_total INT NOT NULL,
            vip_latrine_percentage DECIMAL(5,2) NOT NULL,
            safe_sanitation_total INT NOT NULL,
            safe_sanitation_percentage DECIMAL(5,2) NOT NULL,
            solid_waste_total INT NOT NULL,
            solid_waste_percentage DECIMAL(5,2) NOT NULL,
            complete_sanitation_total INT NOT NULL,
            complete_sanitation_percentage DECIMAL(5,2) NOT NULL,
            
            -- ZOD Status
            total_barangays INT NOT NULL,
            zod_barangays INT NOT NULL,
            zod_barangays_percentage DECIMAL(5,2) NOT NULL,
            total_municipalities INT NOT NULL,
            zod_municipalities INT NOT NULL,
            zod_municipalities_percentage DECIMAL(5,2) NOT NULL,
            
            -- Metadata
            submitted_by VARCHAR(100) NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        if ($conn->query($create_table_sql)) {
            echo "<p style='color: green;'>✅ FHSIS Reports table created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create table: " . $conn->error . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<p><a href='dashboard.php'>Return to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

