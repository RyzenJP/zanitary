<?php
require_once 'db.php';

echo "<h1>🔍 CURRENT MARKER ANALYSIS</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0; }
    .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0; }
    .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 5px 0; }
    .info { color: blue; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 5px 0; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .coordinate { font-family: monospace; }
</style>";

// Get all current markers
$query = "SELECT id, address, lat, lng, status, details FROM markers ORDER BY id";
$result = $conn->query($query);

echo "<h2>📊 Current Marker Data</h2>";

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Address</th><th>Latitude</th><th>Longitude</th><th>Status</th><th>Issues</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $issues = [];
        
        // Check for generic naming
        if (strpos($row['address'], 'Location ') === 0) {
            $issues[] = "Generic name";
        }
        
        // Check for invalid coordinates
        if ($row['lat'] == 0 || $row['lng'] == 0) {
            $issues[] = "Zero coordinates";
        }
        
        // Check for out of bounds
        if ($row['lat'] < 10.4 || $row['lat'] > 10.7 || $row['lng'] < 122.7 || $row['lng'] > 122.95) {
            $issues[] = "Out of bounds";
        }
        
        $issues_text = empty($issues) ? "None" : implode(", ", $issues);
        $row_class = !empty($issues) ? 'style="background-color: #fff3cd;"' : '';
        
        echo "<tr $row_class>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['address'] . "</td>";
        echo "<td class='coordinate'>" . number_format($row['lat'], 6) . "</td>";
        echo "<td class='coordinate'>" . number_format($row['lng'], 6) . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $issues_text . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div class='error'>❌ No markers found in database</div>";
}

$conn->close();
?>
