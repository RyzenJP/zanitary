<?php
session_start();
include 'db.php';

// Check if database connection is successful
if (!$conn || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? 'Connection variable not set'));
}

echo "<h2>Reports Table Setup</h2>";

try {
    // Step 1: Check if reports table exists
    echo "<p>Step 1: Checking if reports table exists...</p>";
    
    $table_check = $conn->query("SHOW TABLES LIKE 'reports'");
    if ($table_check && $table_check->num_rows > 0) {
        echo "<p style='color: green;'>✅ Reports table already exists!</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Reports table does not exist. Creating it...</p>";
        
        // Create reports table
        $create_table_sql = "
        CREATE TABLE reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            report_type ENUM('quarterly', 'annual') NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            submitted_by VARCHAR(100) NOT NULL,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            file_path VARCHAR(500),
            description TEXT,
            year INT,
            quarter VARCHAR(10),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($conn->query($create_table_sql)) {
            echo "<p style='color: green;'>✅ Reports table created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create reports table: " . $conn->error . "</p>";
            exit();
        }
    }
    
    // Step 2: Check table structure
    echo "<p>Step 2: Checking table structure...</p>";
    
    $columns_check = $conn->query("SHOW COLUMNS FROM reports");
    if ($columns_check) {
        echo "<p style='color: green;'>✅ Table structure verified. Columns found:</p>";
        echo "<ul>";
        while ($column = $columns_check->fetch_assoc()) {
            echo "<li>" . $column['Field'] . " - " . $column['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    // Step 3: Insert sample data
    echo "<p>Step 3: Inserting sample data...</p>";
    
    // Check if sample data already exists
    $sample_check = $conn->query("SELECT COUNT(*) as count FROM reports");
    $sample_count = $sample_check->fetch_assoc()['count'];
    
    if ($sample_count == 0) {
        // Insert sample reports
        $sample_data = [
            [
                'title' => 'Q1 2024 Sanitation Report',
                'report_type' => 'quarterly',
                'status' => 'pending',
                'submitted_by' => 'Admin User',
                'year' => 2024,
                'quarter' => 'Q1',
                'description' => 'First quarter sanitation inspection report for 2024'
            ],
            [
                'title' => 'Annual Sanitation Report 2023',
                'report_type' => 'annual',
                'status' => 'approved',
                'submitted_by' => 'Admin User',
                'year' => 2023,
                'quarter' => NULL,
                'description' => 'Annual sanitation inspection report for 2023'
            ],
            [
                'title' => 'Q4 2023 Sanitation Report',
                'report_type' => 'quarterly',
                'status' => 'approved',
                'submitted_by' => 'Admin User',
                'year' => 2023,
                'quarter' => 'Q4',
                'description' => 'Fourth quarter sanitation inspection report for 2023'
            ],
            [
                'title' => 'Q3 2023 Sanitation Report',
                'report_type' => 'quarterly',
                'status' => 'approved',
                'submitted_by' => 'Admin User',
                'year' => 2023,
                'quarter' => 'Q3',
                'description' => 'Third quarter sanitation inspection report for 2023'
            ],
            [
                'title' => 'Q2 2023 Sanitation Report',
                'report_type' => 'quarterly',
                'status' => 'approved',
                'submitted_by' => 'Admin User',
                'year' => 2023,
                'quarter' => 'Q2',
                'description' => 'Second quarter sanitation inspection report for 2023'
            ]
        ];
        
        $insert_sql = "INSERT INTO reports (title, report_type, status, submitted_by, year, quarter, description) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        
        $inserted_count = 0;
        foreach ($sample_data as $data) {
            $stmt->bind_param("sssssss", 
                $data['title'], 
                $data['report_type'], 
                $data['status'], 
                $data['submitted_by'], 
                $data['year'], 
                $data['quarter'], 
                $data['description']
            );
            
            if ($stmt->execute()) {
                $inserted_count++;
            }
        }
        
        echo "<p style='color: green;'>✅ Successfully inserted $inserted_count sample reports!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Sample data already exists ($sample_count reports found).</p>";
    }
    
    // Step 4: Show current data
    echo "<p>Step 4: Current reports in database:</p>";
    
    $reports_query = "SELECT id, title, report_type, status, submitted_by, submitted_at FROM reports ORDER BY submitted_at DESC";
    $reports_result = $conn->query($reports_query);
    
    if ($reports_result && $reports_result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th style='padding: 8px;'>ID</th>";
        echo "<th style='padding: 8px;'>Title</th>";
        echo "<th style='padding: 8px;'>Type</th>";
        echo "<th style='padding: 8px;'>Status</th>";
        echo "<th style='padding: 8px;'>Submitted By</th>";
        echo "<th style='padding: 8px;'>Date</th>";
        echo "</tr>";
        
        while ($report = $reports_result->fetch_assoc()) {
            $status_color = $report['status'] === 'approved' ? '#28a745' : ($report['status'] === 'pending' ? '#ffc107' : '#dc3545');
            echo "<tr>";
            echo "<td style='padding: 8px;'>" . $report['id'] . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($report['title']) . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($report['report_type']) . "</td>";
            echo "<td style='padding: 8px; color: $status_color; font-weight: bold;'>" . htmlspecialchars($report['status']) . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($report['submitted_by']) . "</td>";
            echo "<td style='padding: 8px;'>" . $report['submitted_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No reports found in the database.</p>";
    }
    
    echo "<p style='margin-top: 20px;'><a href='super_admin_dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Super Admin Dashboard</a></p>";
    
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
table {
    background-color: white;
    border-radius: 5px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
</style>

