<?php
require_once 'db.php';

echo "<h2>Checking Client Concerns Database Structure</h2>";

// Check if client_concerns table exists
$tableExists = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($tableExists->num_rows > 0) {
    echo "<p style='color: green;'>✅ client_concerns table exists</p>";
    
    // Show table structure
    echo "<h3>Current Table Structure:</h3>";
    $describeQuery = "DESCRIBE client_concerns";
    $describeResult = mysqli_query($conn, $describeQuery);
    
    if ($describeResult) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($row = mysqli_fetch_assoc($describeResult)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for required columns
    $requiredColumns = [
        'concern_id' => 'Primary key',
        'client_id' => 'Foreign key to clients',
        'location_id' => 'Foreign key to location',
        'concern_type' => 'Type of concern',
        'urgency' => 'Urgency level',
        'description' => 'Concern description',
        'contact_number' => 'Contact number',
        'photo' => 'Optional photo',
        'status' => 'Status (pending, confirmed, inprogress, completed, cancelled)',
        'resolution_note' => 'Admin resolution notes',
        'created_at' => 'Creation timestamp',
        'updated_at' => 'Update timestamp'
    ];
    
    echo "<h3>Checking Required Columns:</h3>";
    foreach ($requiredColumns as $column => $description) {
        $checkColumn = "SHOW COLUMNS FROM client_concerns LIKE '$column'";
        $result = mysqli_query($conn, $checkColumn);
        
        if (mysqli_num_rows($result) > 0) {
            echo "<p style='color: green;'>✅ $column - $description</p>";
        } else {
            echo "<p style='color: red;'>❌ $column - $description (MISSING)</p>";
        }
    }
    
    // Show sample data
    echo "<h3>Sample Data:</h3>";
    $sampleQuery = "SELECT * FROM client_concerns ORDER BY created_at DESC LIMIT 3";
    $sampleResult = mysqli_query($conn, $sampleQuery);
    
    if ($sampleResult && mysqli_num_rows($sampleResult) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Client ID</th><th>Type</th><th>Urgency</th><th>Status</th><th>Created</th></tr>";
        
        while ($row = mysqli_fetch_assoc($sampleResult)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id'] ?? $row['concern_id'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($row['client_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['concern_type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['urgency']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No data found in client_concerns table.</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ client_concerns table does not exist</p>";
}

mysqli_close($conn);
?>
