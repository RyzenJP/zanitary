<?php
/**
 * Fix Role Enum in Users Table
 * This script updates the users table to include all necessary roles
 */

include 'db.php';

try {
    echo "<h2>Fixing Role Enum in Users Table</h2>";
    
    // Check current enum values
    $check_enum = "SHOW COLUMNS FROM users LIKE 'role'";
    $result = $conn->query($check_enum);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "<p><strong>Current role enum:</strong> " . $row['Type'] . "</p>";
    }
    
    // Update the role enum to include all necessary roles
    $alter_sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'field_worker', 'client', 'bhw', 'fhsis_super_admin') NOT NULL";
    
    if ($conn->query($alter_sql)) {
        echo "<p style='color: green;'>✅ Role enum updated successfully!</p>";
        echo "<p>The users table now supports the following roles:</p>";
        echo "<ul>";
        echo "<li><strong>admin</strong> - System Administrator</li>";
        echo "<li><strong>field_worker</strong> - Field Worker</li>";
        echo "<li><strong>client</strong> - Client/Resident</li>";
        echo "<li><strong>bhw</strong> - Barangay Health Worker</li>";
        echo "<li><strong>fhsis_super_admin</strong> - FHSIS Super Administrator</li>";
        echo "</ul>";
        
        // Check updated enum values
        $check_enum_after = "SHOW COLUMNS FROM users LIKE 'role'";
        $result_after = $conn->query($check_enum_after);
        
        if ($result_after && $result_after->num_rows > 0) {
            $row_after = $result_after->fetch_assoc();
            echo "<p><strong>Updated role enum:</strong> " . $row_after['Type'] . "</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Failed to update role enum: " . $conn->error . "</p>";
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
