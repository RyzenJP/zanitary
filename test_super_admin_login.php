<?php
session_start();
include 'db.php';

echo "<h2>Super Admin Login Test</h2>";

// Check if database connection is successful
if (!$conn || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? 'Connection variable not set'));
}

// Check if users table has the fhsis_super_admin role
echo "<h3>1. Checking Database Schema</h3>";
$role_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($role_check && $role_check->num_rows > 0) {
    $column_info = $role_check->fetch_assoc();
    echo "<p>Role column type: " . htmlspecialchars($column_info['Type']) . "</p>";
    
    if (strpos($column_info['Type'], 'fhsis_super_admin') !== false) {
        echo "<p style='color: green;'>✅ fhsis_super_admin role is available in the database</p>";
    } else {
        echo "<p style='color: red;'>❌ fhsis_super_admin role is NOT available in the database</p>";
        echo "<p>Updating database schema...</p>";
        
        $alter_sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'field_worker', 'client', 'fhsis_super_admin') NOT NULL";
        if ($conn->query($alter_sql)) {
            echo "<p style='color: green;'>✅ Database schema updated successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to update database schema: " . $conn->error . "</p>";
        }
    }
} else {
    echo "<p style='color: red;'>❌ Could not check role column</p>";
}

// Check for existing super admin accounts
echo "<h3>2. Checking Existing Super Admin Accounts</h3>";
$check_sql = "SELECT id, username, email, role FROM users WHERE role = 'fhsis_super_admin'";
$result = $conn->query($check_sql);

if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Found " . $result->num_rows . " super admin account(s):</p>";
    while ($row = $result->fetch_assoc()) {
        echo "<p>- ID: " . $row['id'] . " | Username: " . htmlspecialchars($row['username']) . " | Email: " . htmlspecialchars($row['email']) . " | Role: " . htmlspecialchars($row['role']) . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ No super admin accounts found. You need to create one first.</p>";
    echo "<p><a href='create_super_admin.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Create Super Admin Account</a></p>";
}

// Test login simulation
echo "<h3>3. Testing Login Logic</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    
    if (empty($usernameInput) || empty($passwordInput)) {
        echo "<p style='color: red;'>❌ Please enter both username and password.</p>";
    } else {
        // Try to login
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $usernameInput, $usernameInput);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($passwordInput, $user['password'])) {
                echo "<p style='color: green;'>✅ Login successful!</p>";
                echo "<p><strong>User Details:</strong></p>";
                echo "<ul>";
                echo "<li>Username: " . htmlspecialchars($user['username']) . "</li>";
                echo "<li>Email: " . htmlspecialchars($user['email']) . "</li>";
                echo "<li>Role: " . htmlspecialchars($user['role']) . "</li>";
                echo "</ul>";
                
                if ($user['role'] === 'fhsis_super_admin') {
                    echo "<p style='color: green;'>✅ This is a super admin account. Should redirect to super_admin_dashboard.php</p>";
                    echo "<p><a href='super_admin_dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Super Admin Dashboard</a></p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ This account has role: " . htmlspecialchars($user['role']) . " (not fhsis_super_admin)</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ Incorrect password.</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Username or email not found.</p>";
        }
    }
}

// Show test login form
echo "<h3>4. Test Login Form</h3>";
?>
<form method="POST" style="max-width: 400px; margin: 20px 0;">
    <div style="margin-bottom: 15px;">
        <label for="username" style="display: block; margin-bottom: 5px; font-weight: bold;">Username or Email:</label>
        <input type="text" id="username" name="username" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
    </div>
    
    <div style="margin-bottom: 15px;">
        <label for="password" style="display: block; margin-bottom: 5px; font-weight: bold;">Password:</label>
        <input type="password" id="password" name="password" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
    </div>
    
    <button type="submit" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
        Test Login
    </button>
</form>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background-color: #f5f5f5;
}
h2, h3 {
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
