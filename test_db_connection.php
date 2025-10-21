<?php
echo "Testing database connection...\n";

// Test 1: Basic MySQL connection
echo "1. Testing basic MySQL connection...\n";
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "u520834156_DBBagoWaters25";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        echo "❌ Connection failed: " . $conn->connect_error . "\n";
    } else {
        echo "✅ Database connection successful!\n";
        echo "MySQL version: " . $conn->server_info . "\n";
        
        // Test 2: Check if database exists
        echo "\n2. Checking if database exists...\n";
        $result = $conn->query("SHOW DATABASES LIKE '$dbname'");
        if ($result->num_rows > 0) {
            echo "✅ Database '$dbname' exists\n";
        } else {
            echo "❌ Database '$dbname' does not exist\n";
        }
        
        // Test 3: Check if we can query tables
        echo "\n3. Checking tables in database...\n";
        $result = $conn->query("SHOW TABLES");
        if ($result) {
            echo "✅ Tables found: " . $result->num_rows . "\n";
            while ($row = $result->fetch_array()) {
                echo "   - " . $row[0] . "\n";
            }
        } else {
            echo "❌ Error querying tables: " . $conn->error . "\n";
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
}

echo "\n4. Testing alternative connection method...\n";
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ PDO connection successful!\n";
} catch (PDOException $e) {
    echo "❌ PDO connection failed: " . $e->getMessage() . "\n";
}
?>
