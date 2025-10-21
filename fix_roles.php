<?php
/**
 * Fix Roles in Users Table
 * This script ensures all necessary roles are available in the users table
 */

include 'db.php';

try {
    echo "<h2>Fixing Roles in Users Table</h2>";
    
    // Step 1: Update the role enum
    echo "<p>Step 1: Updating role enum...</p>";
    $alter_sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'field_worker', 'client', 'bhw', 'fhsis_super_admin') NOT NULL";
    
    if ($conn->query($alter_sql)) {
        echo "<p style='color: green;'>✅ Role enum updated successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to update role enum: " . $conn->error . "</p>";
        exit();
    }
    
    // Step 2: Check existing users
    echo "<p>Step 2: Checking existing users...</p>";
    $check_users = "SELECT id, username, role FROM users";
    $result = $conn->query($check_users);
    
    if ($result && $result->num_rows > 0) {
        echo "<p><strong>Existing users:</strong></p>";
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>ID: {$row['id']} - Username: {$row['username']} - Role: {$row['role']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No users found in the database.</p>";
    }
    
    // Step 3: Create sample users for each role (optional)
    echo "<p>Step 3: Creating sample users for each role...</p>";
    
    $sample_users = [
        ['admin_test', 'admin@test.com', 'admin', 'Test Admin', 'System Administrator'],
        ['field_worker_test', 'worker@test.com', 'field_worker', 'Test Field Worker', 'Field Worker'],
        ['client_test', 'client@test.com', 'client', 'Test Client', 'Client/Resident'],
        ['bhw_test', 'bhw@test.com', 'bhw', 'Test BHW', 'Barangay Health Worker'],
        ['super_admin_test', 'super@test.com', 'fhsis_super_admin', 'Test Super Admin', 'FHSIS Super Administrator']
    ];
    
    $insert_stmt = $conn->prepare("INSERT INTO users (username, email, password, role, name, bio, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
    
    foreach ($sample_users as $user) {
        // Check if user already exists
        $check_user = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_user);
        $check_stmt->bind_param("ss", $user[0], $user[1]);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            $hashed_password = password_hash('password123', PASSWORD_DEFAULT);
            $is_active = 1;
            $insert_stmt->bind_param("ssssssi", $user[0], $user[1], $hashed_password, $user[2], $user[3], $user[4], $is_active);
            
            if ($insert_stmt->execute()) {
                echo "<p style='color: green;'>✅ Created {$user[2]} user: {$user[0]}</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to create {$user[2]} user: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ User {$user[0]} already exists</p>";
        }
    }
    
    echo "<p style='color: green;'>✅ Role system setup complete!</p>";
    echo "<p><strong>Available roles:</strong></p>";
    echo "<ul>";
    echo "<li><strong>admin</strong> - System Administrator</li>";
    echo "<li><strong>field_worker</strong> - Field Worker</li>";
    echo "<li><strong>client</strong> - Client/Resident</li>";
    echo "<li><strong>bhw</strong> - Barangay Health Worker</li>";
    echo "<li><strong>fhsis_super_admin</strong> - FHSIS Super Administrator</li>";
    echo "</ul>";
    
    echo "<p><strong>Sample login credentials (password: password123):</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin_test</li>";
    echo "<li>Field Worker: field_worker_test</li>";
    echo "<li>Client: client_test</li>";
    echo "<li>BHW: bhw_test</li>";
    echo "<li>Super Admin: super_admin_test</li>";
    echo "</ul>";
    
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
