<?php
session_start();
include 'db.php';

echo "<h1>🔧 System Test - Bypass Redirect Loop</h1>";

// Clear any existing session to start fresh
if (isset($_GET['clear'])) {
    session_destroy();
    echo "<p style='color: green;'>✅ Session cleared. <a href='test_system.php'>Refresh</a></p>";
    exit;
}

// Test database connection
echo "<h2>Test 1: Database Connection</h2>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
}

// Test users table
echo "<h2>Test 2: Users Table</h2>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<p style='color: green;'>✅ Users table exists</p>";
    echo "<p><strong>Columns:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ Users table not found: " . $conn->error . "</p>";
}

// Show existing users
echo "<h2>Test 3: Existing Users</h2>";
$stmt = $conn->prepare("SELECT id, username, email, role FROM users LIMIT 10");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Found " . $result->num_rows . " user(s)</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No users found</p>";
}

// Create test admin user
echo "<h2>Test 4: Create Test Admin User</h2>";
if (isset($_POST['create_admin'])) {
    $username = 'testadmin';
    $email = 'testadmin@example.com';
    $password = 'test123';
    $role = 'admin';
    
    // Check if user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p style='color: orange;'>⚠️ Test admin user already exists</p>";
    } else {
        // Create user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Test admin user created successfully!</p>";
            echo "<p><strong>Username:</strong> $username</p>";
            echo "<p><strong>Password:</strong> $password</p>";
            echo "<p><strong>Role:</strong> $role</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create test admin user: " . $stmt->error . "</p>";
        }
    }
}

echo "<form method='POST' style='margin: 20px 0;'>";
echo "<button type='submit' name='create_admin' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Create Test Admin User</button>";
echo "</form>";

// Create test BHW user
echo "<h2>Test 5: Create Test BHW User</h2>";
if (isset($_POST['create_bhw'])) {
    $username = 'testbhw';
    $email = 'testbhw@example.com';
    $password = 'test123';
    $role = 'bhw';
    
    // Check if user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p style='color: orange;'>⚠️ Test BHW user already exists</p>";
    } else {
        // Create user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Test BHW user created successfully!</p>";
            echo "<p><strong>Username:</strong> $username</p>";
            echo "<p><strong>Password:</strong> $password</p>";
            echo "<p><strong>Role:</strong> $role</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create test BHW user: " . $stmt->error . "</p>";
        }
    }
}

echo "<form method='POST' style='margin: 20px 0;'>";
echo "<button type='submit' name='create_bhw' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Create Test BHW User</button>";
echo "</form>";

// Test login functionality
echo "<h2>Test 6: Test Login</h2>";
if (isset($_POST['test_login'])) {
    $username = $_POST['test_username'];
    $password = $_POST['test_password'];
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            echo "<p style='color: green;'>✅ Login successful!</p>";
            echo "<p><strong>Username:</strong> " . $user['username'] . "</p>";
            echo "<p><strong>Role:</strong> " . $user['role'] . "</p>";
            echo "<p><strong>Email:</strong> " . $user['email'] . "</p>";
        } else {
            echo "<p style='color: red;'>❌ Incorrect password</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ User not found</p>";
    }
}

echo "<form method='POST' style='margin: 20px 0; border: 1px solid #ccc; padding: 20px; border-radius: 5px;'>";
echo "<h3>Test Login:</h3>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Username/Email: </label><br>";
echo "<input type='text' name='test_username' placeholder='Enter username or email' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Password: </label><br>";
echo "<input type='password' name='test_password' placeholder='Enter password' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<button type='submit' name='test_login' style='background: #ffc107; color: black; padding: 10px 20px; border: none; border-radius: 5px;'>Test Login</button>";
echo "</form>";

echo "<h2>🚀 Quick Actions</h2>";
echo "<p>";
echo "<a href='test_system.php?clear=1' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🗑️ Clear Session</a>";
echo "<a href='index.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔑 Main Login</a>";
echo "<a href='quick_test.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔍 Quick Test</a>";
echo "</p>";

$conn->close();
?>
