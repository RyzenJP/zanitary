<?php
// Minimal test version of index.php
session_start();

echo "<!DOCTYPE html>";
echo "<html><head><title>Sanitary System - Test</title></head><body>";
echo "<h1>Sanitary System Test Page</h1>";
echo "<p>PHP is working correctly!</p>";
echo "<p>Session started: " . (session_status() === PHP_SESSION_ACTIVE ? "Yes" : "No") . "</p>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "u520834156_DBBagoWaters25";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
        echo "<p><strong>Solution:</strong> Please start MySQL in XAMPP Control Panel</p>";
    } else {
        echo "<p style='color: green;'>✅ Database connection successful!</p>";
        
        // Test a simple query
        $result = $conn->query("SHOW TABLES");
        if ($result) {
            echo "<p>Tables found: " . $result->num_rows . "</p>";
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database exception: " . $e->getMessage() . "</p>";
}

echo "<h2>System Information</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Server: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";

echo "<h2>Quick Actions</h2>";
echo "<a href='test.php'>Test Basic PHP</a><br>";
echo "<a href='simple_index.php'>Simple Index</a><br>";
echo "<a href='index.php'>Full Index (Original)</a><br>";

echo "</body></html>";
?>
