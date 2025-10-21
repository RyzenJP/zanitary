<?php
/**
 * Debug Roles
 * This script helps debug role-related issues in the users table
 */

include 'db.php';

try {
    echo "<h2>Role Debug Information</h2>";
    
    // Check if users table exists
    $check_table = "SHOW TABLES LIKE 'users'";
    $result = $conn->query($check_table);
    
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Users table exists</p>";
        
        // Check table structure
        echo "<p><strong>Users table structure:</strong></p>";
        $describe = "DESCRIBE users";
        $result = $conn->query($describe);
        
        if ($result && $result->num_rows > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Check role enum specifically
        echo "<p><strong>Role column details:</strong></p>";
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
        }
        
        // Check existing users and their roles
        echo "<p><strong>Existing users and their roles:</strong></p>";
        $check_users = "SELECT id, username, role, is_active FROM users ORDER BY id";
        $result = $conn->query($check_users);
        
        if ($result && $result->num_rows > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Active</th></tr>";
            while ($row = $result->fetch_assoc()) {
                $active_status = $row['is_active'] ? 'Yes' : 'No';
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                echo "<td>" . $active_status . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No users found in the database.</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Users table does not exist</p>";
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
table {
    margin: 10px 0;
}
th, td {
    padding: 8px;
    text-align: left;
}
th {
    background-color: #f2f2f2;
}
</style>
