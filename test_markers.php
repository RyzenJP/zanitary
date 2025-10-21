<?php
include 'db.php';

echo "<h2>Testing Marker Data</h2>";

// Test 1: Check all markers without any WHERE clause
echo "<h3>1. All Markers (No WHERE clause):</h3>";
$sql1 = "SELECT id, address, lat, lng, status FROM markers";
$result1 = $conn->query($sql1);
echo "<p>Total markers found: " . $result1->num_rows . "</p>";

if ($result1->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Address</th><th>Lat</th><th>Lng</th><th>Status</th></tr>";
    while ($row = $result1->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['address'] . "</td>";
        echo "<td>" . $row['lat'] . "</td>";
        echo "<td>" . $row['lng'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 2: Check markers with the current WHERE clause
echo "<h3>2. Markers with Current WHERE clause:</h3>";
$sql2 = "SELECT 
          m.*, 
          u.username AS assigned_worker_username,
          u.name AS assigned_worker_fullname
        FROM markers m 
        LEFT JOIN users u 
        ON m.assigned_worker = u.id
        WHERE (m.lat != 0 AND m.lng != 0) OR m.address IS NOT NULL
        ORDER BY m.created_at DESC";

$result2 = $conn->query($sql2);
echo "<p>Markers after WHERE clause: " . $result2->num_rows . "</p>";

if ($result2->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Address</th><th>Lat</th><th>Lng</th><th>Status</th><th>Worker</th></tr>";
    while ($row = $result2->fetch_assoc()) {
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
}

// Test 3: Check markers with zero coordinates
echo "<h3>3. Markers with Zero Coordinates:</h3>";
$sql3 = "SELECT id, address, lat, lng FROM markers WHERE lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL";
$result3 = $conn->query($sql3);
echo "<p>Markers with zero/null coordinates: " . $result3->num_rows . "</p>";

if ($result3->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Address</th><th>Lat</th><th>Lng</th></tr>";
    while ($row = $result3->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['address'] . "</td>";
        echo "<td>" . $row['lat'] . "</td>";
        echo "<td>" . $row['lng'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conn->close();
?>
