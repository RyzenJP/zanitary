<?php
session_start();
require_once 'db.php';

echo "<h2>Database Schema Check</h2>";

// Check client_concerns table structure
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
    echo "Error: " . $conn->error;
}

// Check if estimated_resolution_date and assigned_to columns exist
echo "<h3>Checking for new columns:</h3>";
$columns = ['estimated_resolution_date', 'assigned_to'];
foreach ($columns as $column) {
    $check = $conn->query("SHOW COLUMNS FROM client_concerns LIKE '$column'");
    if ($check->num_rows > 0) {
        echo "✅ Column '$column' exists<br>";
    } else {
        echo "❌ Column '$column' missing - adding it...<br>";
        if ($column === 'estimated_resolution_date') {
            $conn->query("ALTER TABLE client_concerns ADD COLUMN estimated_resolution_date DATE NULL");
        } elseif ($column === 'assigned_to') {
            $conn->query("ALTER TABLE client_concerns ADD COLUMN assigned_to VARCHAR(100) NULL");
        }
        echo "✅ Column '$column' added<br>";
    }
}

$conn->close();
?>
