<?php
// Test the get_all_markers.php API directly
$url = 'http://localhost/sanitary/get_all_markers.php';
$response = file_get_contents($url);

echo "<h2>Debug: get_all_markers.php Response</h2>";
echo "<pre>";
echo htmlspecialchars($response);
echo "</pre>";

// Also test the raw database query
include 'db.php';

echo "<h2>Debug: Direct Database Query</h2>";
$sql = "SELECT 
          m.*, 
          u.username AS assigned_worker_username,
          u.name AS assigned_worker_fullname
        FROM markers m 
        LEFT JOIN users u 
        ON m.assigned_worker = u.id
        ORDER BY m.created_at DESC";

$result = $conn->query($sql);
echo "<p>Total markers in database: " . $result->num_rows . "</p>";

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Address</th><th>Lat</th><th>Lng</th><th>Status</th><th>Worker</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['address'] . "</td>";
        echo "<td>" . $row['lat'] . "</td>";
        echo "<td>" . $row['lng'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['assigned_worker_username'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No markers found in database!</p>";
}

$conn->close();
?>
