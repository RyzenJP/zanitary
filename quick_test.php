<?php
session_start();
include 'db.php';

echo "<h1>🔧 BHW System Quick Test</h1>";

// Test 1: Database Connection
echo "<h2>Test 1: Database Connection</h2>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
}

// Test 2: Check if users table exists
echo "<h2>Test 2: Users Table Structure</h2>";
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

// Test 3: Check for BHW users
echo "<h2>Test 3: BHW Users</h2>";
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

// Test 4: Check if BHW dashboard file exists
echo "<h2>Test 4: BHW Dashboard File</h2>";
if (file_exists('bhw_dashboard.php')) {
    echo "<p style='color: green;'>✅ bhw_dashboard.php exists</p>";
} else {
    echo "<p style='color: red;'>❌ bhw_dashboard.php not found</p>";
}

// Test 5: Check if auth middleware exists
echo "<h2>Test 5: Auth Middleware</h2>";
if (file_exists('includes/auth_middleware.php')) {
    echo "<p style='color: green;'>✅ auth_middleware.php exists</p>";
} else {
    echo "<p style='color: red;'>❌ auth_middleware.php not found</p>";
}

// Test 6: Current Session
echo "<h2>Test 6: Current Session</h2>";
if (empty($_SESSION)) {
    echo "<p style='color: blue;'>ℹ️ No active session</p>";
} else {
    echo "<p style='color: green;'>✅ Active session found</p>";
    echo "<pre>" . print_r($_SESSION, true) . "</pre>";
}

echo "<h2>🚀 Quick Actions</h2>";
echo "<p>";
echo "<a href='test_bhw_login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔍 Detailed Test</a>";
echo "<a href='index.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔑 Login Page</a>";
echo "<a href='dashboard.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👨‍💼 Admin Dashboard</a>";
echo "</p>";

$conn->close();
?>
