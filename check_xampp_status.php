<?php
echo "<h2>XAMPP Status Check</h2>";

// Check if we can connect to MySQL
echo "<h3>1. MySQL Connection Test</h3>";
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "u520834156_DBBagoWaters25";

try {
    // First try without database
    $conn = new mysqli($servername, $username, $password);
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>❌ MySQL Connection Failed: " . $conn->connect_error . "</p>";
        echo "<p><strong>Solution:</strong> Start MySQL service in XAMPP Control Panel</p>";
    } else {
        echo "<p style='color: green;'>✅ MySQL Server is running</p>";
        
        // Check if database exists
        $result = $conn->query("SHOW DATABASES LIKE '$dbname'");
        if ($result->num_rows > 0) {
            echo "<p style='color: green;'>✅ Database '$dbname' exists</p>";
            
            // Try to select the database
            $conn->select_db($dbname);
            if ($conn->error) {
                echo "<p style='color: red;'>❌ Cannot access database: " . $conn->error . "</p>";
            } else {
                echo "<p style='color: green;'>✅ Database connection successful</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Database '$dbname' does not exist</p>";
            echo "<p><strong>Available databases:</strong></p><ul>";
            $result = $conn->query("SHOW DATABASES");
            while ($row = $result->fetch_array()) {
                echo "<li>" . $row[0] . "</li>";
            }
            echo "</ul>";
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

// Check Apache
echo "<h3>2. Apache Status</h3>";
if (function_exists('apache_get_version')) {
    echo "<p style='color: green;'>✅ Apache is running: " . apache_get_version() . "</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Apache status unknown (function not available)</p>";
}

// Check PHP
echo "<h3>3. PHP Status</h3>";
echo "<p style='color: green;'>✅ PHP Version: " . phpversion() . "</p>";

// Check if we can access the main files
echo "<h3>4. File Access Test</h3>";
$files_to_check = ['index.php', 'client.php', 'map.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

echo "<h3>5. Quick Fix Instructions</h3>";
echo "<ol>";
echo "<li>Open XAMPP Control Panel</li>";
echo "<li>Make sure both <strong>Apache</strong> and <strong>MySQL</strong> are running (green status)</li>";
echo "<li>If MySQL is not running, click 'Start' next to MySQL</li>";
echo "<li>If Apache is not running, click 'Start' next to Apache</li>";
echo "<li>Try accessing <a href='index.php'>localhost/sanitary/index.php</a> again</li>";
echo "</ol>";
?>
