<?php
// Quick database connection test
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "u520834156_DBBagoWaters25";

echo "Testing connection to: $servername\n";
echo "Database: $dbname\n";

// First, try to connect without specifying database
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "✅ Connected to MySQL server\n";

// Check if database exists
$result = $conn->query("SHOW DATABASES LIKE '$dbname'");
if ($result->num_rows > 0) {
    echo "✅ Database '$dbname' exists\n";
    
    // Try to connect to the specific database
    $conn->select_db($dbname);
    if ($conn->error) {
        echo "❌ Error selecting database: " . $conn->error . "\n";
    } else {
        echo "✅ Successfully connected to database '$dbname'\n";
        
        // Show tables
        $result = $conn->query("SHOW TABLES");
        echo "Tables found: " . $result->num_rows . "\n";
    }
} else {
    echo "❌ Database '$dbname' does not exist\n";
    echo "Available databases:\n";
    $result = $conn->query("SHOW DATABASES");
    while ($row = $result->fetch_array()) {
        echo "  - " . $row[0] . "\n";
    }
}

$conn->close();
?>
