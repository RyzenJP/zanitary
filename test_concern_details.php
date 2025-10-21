<?php
require_once 'db.php';
session_start();

// Test database connection
echo "<h2>Database Connection Test</h2>";
if ($conn) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit();
}

// Check if client_concerns table exists
echo "<h2>Table Structure Test</h2>";
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result && $result->num_rows > 0) {
    echo "✅ client_concerns table exists<br>";
} else {
    echo "❌ client_concerns table does not exist<br>";
    exit();
}

// Show table structure
echo "<h3>client_concerns table structure:</h3>";
$result = $conn->query("DESCRIBE client_concerns");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Error describing table: " . $conn->error . "<br>";
}

// Check if there are any concerns in the table
echo "<h3>Sample data from client_concerns:</h3>";
$result = $conn->query("SELECT * FROM client_concerns LIMIT 3");
if ($result && $result->num_rows > 0) {
    echo "<table border='1'>";
    $first = true;
    while ($row = $result->fetch_assoc()) {
        if ($first) {
            echo "<tr>";
            foreach (array_keys($row) as $key) {
                echo "<th>" . $key . "</th>";
            }
            echo "</tr>";
            $first = false;
        }
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No data found in client_concerns table<br>";
}

// Test the exact query from the AJAX endpoint
echo "<h3>Testing AJAX Query:</h3>";
$test_concern_id = 1; // Test with ID 1
$stmt = $conn->prepare("
    SELECT cc.*, c.name as client_name, c.email as client_email, 
           c.contact_number as client_phone, l.location_name
    FROM client_concerns cc 
    JOIN clients c ON cc.client_id = c.client_id 
    LEFT JOIN location l ON cc.location_id = l.location_id 
    WHERE cc.id = ?
");

if ($stmt) {
    $stmt->bind_param("i", $test_concern_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $concern = $result->fetch_assoc();
            echo "✅ Query successful for concern ID $test_concern_id<br>";
            echo "<pre>" . print_r($concern, true) . "</pre>";
        } else {
            echo "❌ No concern found with ID $test_concern_id<br>";
        }
    } else {
        echo "❌ Query execution failed: " . $stmt->error . "<br>";
    }
    $stmt->close();
} else {
    echo "❌ Query preparation failed: " . $conn->error . "<br>";
}

echo "<h3>Session Information:</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";
?>
