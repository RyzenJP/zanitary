<?php
require_once 'db.php';

echo "<h2>Adding Missing Columns to service_requests Table</h2>";

// Check if rejection_reason column exists
$checkRejectionReason = "SHOW COLUMNS FROM service_requests LIKE 'rejection_reason'";
$result = mysqli_query($conn, $checkRejectionReason);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Adding rejection_reason column...</p>";
    $addRejectionReason = "ALTER TABLE service_requests ADD COLUMN rejection_reason TEXT AFTER admin_response";
    if (mysqli_query($conn, $addRejectionReason)) {
        echo "<p style='color: green;'>✅ rejection_reason column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to add rejection_reason column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ rejection_reason column already exists.</p>";
}

// Check if rejected_by column exists
$checkRejectedBy = "SHOW COLUMNS FROM service_requests LIKE 'rejected_by'";
$result = mysqli_query($conn, $checkRejectedBy);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Adding rejected_by column...</p>";
    $addRejectedBy = "ALTER TABLE service_requests ADD COLUMN rejected_by INT AFTER rejection_reason";
    if (mysqli_query($conn, $addRejectedBy)) {
        echo "<p style='color: green;'>✅ rejected_by column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to add rejected_by column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ rejected_by column already exists.</p>";
}

// Check if rejected_at column exists
$checkRejectedAt = "SHOW COLUMNS FROM service_requests LIKE 'rejected_at'";
$result = mysqli_query($conn, $checkRejectedAt);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Adding rejected_at column...</p>";
    $addRejectedAt = "ALTER TABLE service_requests ADD COLUMN rejected_at TIMESTAMP NULL AFTER rejected_by";
    if (mysqli_query($conn, $addRejectedAt)) {
        echo "<p style='color: green;'>✅ rejected_at column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to add rejected_at column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ rejected_at column already exists.</p>";
}

// Show updated table structure
echo "<h3>Updated service_requests table structure:</h3>";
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

mysqli_close($conn);
?>
