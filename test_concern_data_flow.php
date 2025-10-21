<?php
require_once 'db.php';
session_start();

echo "<h2>Concern Data Flow Test</h2>";

// Test database connection
if (!$conn) {
    echo "❌ Database connection failed<br>";
    exit();
}
echo "✅ Database connection successful<br>";

// Check if client_concerns table exists and has data
$result = $conn->query("SELECT COUNT(*) as count FROM client_concerns");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    echo "✅ client_concerns table exists with $count records<br>";
} else {
    echo "❌ client_concerns table does not exist<br>";
    exit();
}

// Show sample concerns with admin responses
echo "<h3>Concerns with Admin Responses:</h3>";
$result = $conn->query("
    SELECT cc.id, cc.concern_type, cc.status, cc.admin_notes, cc.resolution_notes, 
           cc.desired_outcome, cc.contact_preference, cc.photo, cc.updated_at,
           c.name as client_name
    FROM client_concerns cc
    JOIN clients c ON cc.client_id = c.client_id
    WHERE (cc.admin_notes IS NOT NULL AND cc.admin_notes != '') 
    OR (cc.resolution_notes IS NOT NULL AND cc.resolution_notes != '')
    ORDER BY cc.updated_at DESC
    LIMIT 5
");

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Client</th><th>Type</th><th>Status</th><th>Admin Notes</th><th>Resolution</th><th>Updated</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['client_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['concern_type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($row['admin_notes'] ?? '', 0, 50)) . "...</td>";
        echo "<td>" . htmlspecialchars(substr($row['resolution_notes'] ?? '', 0, 50)) . "...</td>";
        echo "<td>" . ($row['updated_at'] ? date('M j, Y g:i A', strtotime($row['updated_at'])) : 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No concerns found with admin responses<br>";
}

// Test the exact AJAX query
echo "<h3>Testing AJAX Query:</h3>";
$test_concern_id = 1; // Test with first concern
$stmt = $conn->prepare("
    SELECT cc.*, c.name as client_name, c.email as client_email, 
           c.contact_number as client_phone, l.location_name,
           cc.admin_notes, cc.resolution_notes, cc.desired_outcome, 
           cc.contact_preference, cc.photo, cc.updated_at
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
            echo "✅ AJAX query successful for concern ID $test_concern_id<br>";
            echo "<h4>Retrieved Data:</h4>";
            echo "<pre>";
            print_r($concern);
            echo "</pre>";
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

// Test session data
echo "<h3>Session Information:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test AJAX endpoint directly
echo "<h3>Testing AJAX Endpoint:</h3>";
$test_url = "ajax/get_concern_details.php?concern_id=1";
echo "Testing URL: $test_url<br>";

// Simulate a request to the AJAX endpoint
$_GET['concern_id'] = 1;
ob_start();
include 'ajax/get_concern_details.php';
$ajax_response = ob_get_clean();

echo "<h4>AJAX Response:</h4>";
echo "<pre>";
echo htmlspecialchars($ajax_response);
echo "</pre>";

// Try to decode JSON
$decoded = json_decode($ajax_response, true);
if ($decoded) {
    echo "<h4>Decoded Response:</h4>";
    echo "<pre>";
    print_r($decoded);
    echo "</pre>";
} else {
    echo "❌ Failed to decode JSON response<br>";
}
?>
