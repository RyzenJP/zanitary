<?php
session_start();
include 'db.php';

echo "<h2>BHW Login Debug Test</h2>";

// Test database connection
if ($conn->connect_error) {
    echo "<p style='color: red;'>Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
}

echo "<h3>Current Session:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// First, let's check what columns exist in the users table
echo "<h3>Database Structure Check:</h3>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<p><strong>Users table columns:</strong></p>";
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>Could not describe users table: " . $conn->error . "</p>";
}

echo "<h3>Available BHW Users in Database:</h3>";
// Use a safer query that only selects existing columns
$stmt = $conn->prepare("SELECT id, username, email, role, password FROM users WHERE role = 'bhw'");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Password Hash</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td style='font-size: 10px;'>" . substr($row['password'], 0, 20) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No BHW users found in database.</p>";
}

echo "<h3>Test BHW Login Form:</h3>";
echo "<form method='POST' action='index.php' style='border: 1px solid #ccc; padding: 20px; border-radius: 5px;'>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Username or Email: </label><br>";
echo "<input type='text' name='username' placeholder='Enter username or email' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Password: </label><br>";
echo "<input type='password' name='password' placeholder='Enter password' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Login as BHW</button>";
echo "</form>";

echo "<h3>Manual Login Test:</h3>";
echo "<p>Try logging in with one of the BHW accounts above. If it doesn't work, check:</p>";
echo "<ul>";
echo "<li>Username/email is correct</li>";
echo "<li>Password is correct</li>";
echo "<li>Role is set to 'bhw'</li>";
echo "<li>User is active (is_active = 1)</li>";
echo "</ul>";

echo "<h3>Create Test BHW User:</h3>";
echo "<form method='POST' action='create_test_bhw.php' style='border: 1px solid #ccc; padding: 20px; border-radius: 5px; margin-top: 20px;'>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Username: </label><br>";
echo "<input type='text' name='username' value='testbhw' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Email: </label><br>";
echo "<input type='email' name='email' value='testbhw@example.com' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<div style='margin-bottom: 10px;'>";
echo "<label>Password: </label><br>";
echo "<input type='password' name='password' value='test123' style='width: 300px; padding: 5px;' required><br><br>";
echo "</div>";
echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Create Test BHW User</button>";
echo "</form>";

echo "<h3>Quick Test Links:</h3>";
echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Go to Main Login</a>";
echo "<a href='dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Admin Dashboard</a></p>";

$conn->close();
?>
