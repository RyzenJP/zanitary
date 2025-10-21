<?php
/**
 * Setup FHSIS Reports Table
 * This script creates the fhsis_reports table for the Super Admin dashboard
 */

include 'db.php';

try {
    // Create fhsis_reports table
    $create_table = "CREATE TABLE IF NOT EXISTS fhsis_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_type VARCHAR(100) NOT NULL,
        quarter VARCHAR(20) NOT NULL,
        year INT NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        submitted_by VARCHAR(100) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_table)) {
        echo "<h2>✅ FHSIS Reports Table Setup Complete</h2>";
        echo "<p style='color: green;'>The fhsis_reports table has been created successfully!</p>";
        
        // Insert sample data
        $sample_data = [
            ['Water Quality Report', 'Q1', 2024, 'Barangay Poblacion', 'BHW Juan Dela Cruz', 'uploads/reports/water_quality_q1_2024.pdf', 'approved'],
            ['Sanitation Report', 'Q1', 2024, 'Barangay Sagasa', 'BHW Maria Santos', 'uploads/reports/sanitation_q1_2024.pdf', 'pending'],
            ['Health Survey', 'Q2', 2024, 'Barangay Ma-ao', 'BHW Pedro Garcia', 'uploads/reports/health_survey_q2_2024.pdf', 'approved'],
            ['Environmental Report', 'Q2', 2024, 'Barangay Granada', 'BHW Ana Rodriguez', 'uploads/reports/environmental_q2_2024.pdf', 'rejected'],
            ['Annual Summary', 'Annual', 2023, 'All Barangays', 'Super Admin', 'uploads/reports/annual_summary_2023.pdf', 'approved']
        ];
        
        $insert_stmt = $conn->prepare("INSERT INTO fhsis_reports (report_type, quarter, year, barangay, submitted_by, file_path, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sample_data as $data) {
            $insert_stmt->bind_param("ssissss", $data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $data[6]);
            $insert_stmt->execute();
        }
        
        echo "<p style='color: blue;'>Sample data has been inserted successfully!</p>";
        echo "<p><strong>Sample Reports:</strong></p>";
        echo "<ul>";
        foreach ($sample_data as $data) {
            echo "<li>{$data[0]} - {$data[1]} {$data[2]} - {$data[3]} - Status: {$data[6]}</li>";
        }
        echo "</ul>";
        
        echo "<p style='color: green;'>✅ FHSIS Reports system is now ready to use!</p>";
        echo "<p><a href='super_admin_dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Super Admin Dashboard</a></p>";
        
    } else {
        echo "<p style='color: red;'>❌ Error creating fhsis_reports table: " . $conn->error . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background-color: #f5f5f5;
}
h2 {
    color: #333;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
}
p {
    margin: 10px 0;
    line-height: 1.5;
}
ul {
    margin: 10px 0;
    padding-left: 20px;
}
li {
    margin: 5px 0;
}
</style>
