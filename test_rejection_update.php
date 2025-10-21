<?php
require_once 'db.php';

echo "<h2>Testing Service Request Rejection Update</h2>";

// Test the rejection update query
$testQuery = "UPDATE service_requests 
              SET status = 'rejected', 
                  rejection_reason = 'Test rejection reason',
                  updated_at = NOW()
              WHERE request_id = 7";

echo "<p><strong>Executing query:</strong></p>";
echo "<pre>" . htmlspecialchars($testQuery) . "</pre>";

try {
    $result = mysqli_query($conn, $testQuery);
    
    if ($result) {
        $affectedRows = mysqli_affected_rows($conn);
        echo "<p style='color: green;'><strong>✅ Query executed successfully!</strong></p>";
        echo "<p>Affected rows: " . $affectedRows . "</p>";
        
        if ($affectedRows > 0) {
            echo "<p style='color: green;'>✅ Service request #7 has been rejected successfully!</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ No rows were affected. Service request #7 might not exist.</p>";
        }
    } else {
        echo "<p style='color: red;'><strong>❌ Query failed!</strong></p>";
        echo "<p>Error: " . mysqli_error($conn) . "</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>❌ Exception occurred!</strong></p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}

// Check the current structure of service_requests table
echo "<h3>Checking service_requests table structure:</h3>";
$describeQuery = "DESCRIBE service_requests";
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
} else {
    echo "<p style='color: red;'>Failed to describe table: " . mysqli_error($conn) . "</p>";
}

// Check if service request #7 exists
echo "<h3>Checking if service request #7 exists:</h3>";
$checkQuery = "SELECT * FROM service_requests WHERE request_id = 7";
$checkResult = mysqli_query($conn, $checkQuery);

if ($checkResult && mysqli_num_rows($checkResult) > 0) {
    $request = mysqli_fetch_assoc($checkResult);
    echo "<p style='color: green;'>✅ Service request #7 found:</p>";
    echo "<pre>" . print_r($request, true) . "</pre>";
} else {
    echo "<p style='color: orange;'>⚠️ Service request #7 not found.</p>";
    
    // Show available request IDs
    echo "<h4>Available service request IDs:</h4>";
    $availableQuery = "SELECT request_id, client_id, service_type, status FROM service_requests ORDER BY request_id LIMIT 10";
    $availableResult = mysqli_query($conn, $availableQuery);
    
    if ($availableResult && mysqli_num_rows($availableResult) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Request ID</th><th>Client ID</th><th>Service Type</th><th>Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($availableResult)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['request_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['client_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No service requests found in the database.</p>";
    }
}

mysqli_close($conn);
?>
