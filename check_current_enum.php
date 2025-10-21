<?php
/**
 * Check Current Enum Values
 * This script checks the current enum values in the users table
 */

include 'db.php';

try {
    echo "<h2>Current Enum Values in Users Table</h2>";
    
    // Check role enum
    $check_role = "SHOW COLUMNS FROM users LIKE 'role'";
    $result = $conn->query($check_role);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "<p><strong>Role enum:</strong> " . $row['Type'] . "</p>";
        
        // Parse enum values
        preg_match_all("/'([^']+)'/", $row['Type'], $matches);
        if (!empty($matches[1])) {
            echo "<p><strong>Available roles:</strong></p>";
            echo "<ul>";
            foreach ($matches[1] as $role) {
                echo "<li>" . htmlspecialchars($role) . "</li>";
            }
            echo "</ul>";
        }
    } else {
        echo "<p style='color: red;'>❌ Could not retrieve role enum information</p>";
    }
    
    // Check other enum columns if they exist
    $check_enums = "SHOW COLUMNS FROM users WHERE Type LIKE 'enum%'";
    $result = $conn->query($check_enums);
    
    if ($result && $result->num_rows > 0) {
        echo "<p><strong>All enum columns in users table:</strong></p>";
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li><strong>{$row['Field']}:</strong> {$row['Type']}</li>";
        }
        echo "</ul>";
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
