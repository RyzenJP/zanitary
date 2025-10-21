<?php
require_once 'db.php';

echo "<h2>Testing Service Request Rejection Form</h2>";

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    // Check specific fields
    $action = $_POST['service_request_action'] ?? 'not_set';
    $request_id = $_POST['request_id'] ?? 'not_set';
    $rejection_reason = $_POST['rejection_reason'] ?? 'not_set';
    $csrf_token = $_POST['csrf_token'] ?? 'not_set';
    
    echo "<h4>Key Fields:</h4>";
    echo "<p><strong>Action:</strong> $action</p>";
    echo "<p><strong>Request ID:</strong> $request_id</p>";
    echo "<p><strong>Rejection Reason:</strong> $rejection_reason</p>";
    echo "<p><strong>CSRF Token:</strong> " . (empty($csrf_token) ? 'empty' : 'set') . "</p>";
    
    // Test the rejection logic
    if ($action === 'reject' && !empty($rejection_reason) && !empty($request_id)) {
        echo "<h3>Testing Rejection Update:</h3>";
        
        $updateQuery = "UPDATE service_requests 
                       SET status = 'rejected', 
                           rejection_reason = ?,
                           updated_at = NOW()
                       WHERE request_id = ?";
        
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("si", $rejection_reason, $request_id);
        
        if ($stmt->execute()) {
            $affectedRows = $stmt->affected_rows;
            echo "<p style='color: green;'>✅ Rejection update successful! Affected rows: $affectedRows</p>";
        } else {
            echo "<p style='color: red;'>❌ Rejection update failed: " . $stmt->error . "</p>";
        }
        $stmt->close();
    } else {
        echo "<p style='color: orange;'>⚠️ Missing required fields for rejection</p>";
    }
} else {
    echo "<h3>GET Request - No POST data</h3>";
    echo "<p>This page should be accessed via POST request from the rejection form.</p>";
}

// Show current service requests for testing
echo "<h3>Current Service Requests:</h3>";
$query = "SELECT request_id, client_id, service_type, status, rejection_reason FROM service_requests ORDER BY request_id DESC LIMIT 5";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Request ID</th><th>Client ID</th><th>Service Type</th><th>Status</th><th>Rejection Reason</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['request_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['client_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['service_type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['rejection_reason'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No service requests found.</p>";
}

mysqli_close($conn);
?>
