<?php
session_start();
include 'db.php';

echo "<h1>🔧 BHW Login Test</h1>";

// Test database connection
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
}

// Check for BHW users
echo "<h2>BHW Users in Database:</h2>";
$stmt = $conn->prepare("SELECT id, username, email, role FROM users WHERE role = 'bhw'");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Found " . $result->num_rows . " BHW user(s)</p>";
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
    echo "<p style='color: orange;'>⚠️ No BHW users found</p>";
}

// Create a test BHW user if none exist
if ($result->num_rows == 0) {
    echo "<h2>Create Test BHW User:</h2>";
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
                echo "<p><strong>Email:</strong> $email</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to create test BHW user: " . $stmt->error . "</p>";
            }
        }
    }
    
    echo "<form method='POST' style='margin: 20px 0;'>";
    echo "<button type='submit' name='create_bhw' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Create Test BHW User</button>";
    echo "</form>";
}

// Test BHW login
echo "<h2>Test BHW Login:</h2>";
if (isset($_POST['test_bhw_login'])) {
    $username = $_POST['test_username'];
    $password = $_POST['test_password'];
    
    echo "<p><strong>Testing login with:</strong> $username</p>";
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "<p><strong>User found:</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $user['id'] . "</li>";
        echo "<li>Username: " . $user['username'] . "</li>";
        echo "<li>Email: " . $user['email'] . "</li>";
        echo "<li>Role: " . $user['role'] . "</li>";
        echo "</ul>";
        
        if (password_verify($password, $user['password'])) {
            echo "<p style='color: green;'>✅ Password is correct!</p>";
            
            if ($user['role'] === 'bhw') {
                echo "<p style='color: green;'>✅ User role is 'bhw' - should redirect to bhw_dashboard.php</p>";
                
                // Simulate the login process
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['bhw_id'] = $user['id'];
                $_SESSION['bhw_name'] = $user['username'];
                $_SESSION['bhw_username'] = $user['username'];
                
                echo "<p style='color: green;'>✅ Session variables set successfully!</p>";
                echo "<p><strong>Session data:</strong></p>";
                echo "<pre>" . print_r($_SESSION, true) . "</pre>";
                
                echo "<p><a href='bhw_dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to BHW Dashboard</a></p>";
            } else {
                echo "<p style='color: red;'>❌ User role is '" . $user['role'] . "' - should be 'bhw'</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Password is incorrect</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ User not found</p>";
    }
}

echo "<form method='POST' style='margin: 20px 0; border: 1px solid #ccc; padding: 20px; border-radius: 5px;'>";
echo "<h3>Test BHW Login:</h3>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Username/Email: </label><br>";
echo "<input type='text' name='test_username' placeholder='Enter username or email' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Password: </label><br>";
echo "<input type='password' name='test_password' placeholder='Enter password' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<button type='submit' name='test_bhw_login' style='background: #ffc107; color: black; padding: 10px 20px; border: none; border-radius: 5px;'>Test BHW Login</button>";
echo "</form>";

echo "<h2>🚀 Quick Actions</h2>";
echo "<p>";
echo "<a href='index.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔑 Main Login</a>";
echo "<a href='test_system.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔧 System Test</a>";
echo "<a href='bhw_dashboard.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏥 BHW Dashboard</a>";
echo "</p>";

$conn->close();
?>
