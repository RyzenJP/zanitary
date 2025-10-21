<?php
require_once 'db.php';
require_once 'get_accurate_coordinates.php';

echo "<h1>🎯 UPDATE EXISTING MARKERS WITH ACCURATE COORDINATES</h1>";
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

// Check if barangay_coordinates table exists and has data
echo "<h2>📊 Step 1: Checking Barangay Coordinates Table</h2>";

$checkTable = "SELECT COUNT(*) as count FROM barangay_coordinates";
$result = $conn->query($checkTable);
$barangayCount = $result->fetch_assoc()['count'];

if ($barangayCount > 0) {
    echo "<div class='success'>✅ Found $barangayCount accurate coordinates in barangay_coordinates table</div>";
} else {
    echo "<div class='error'>❌ No data found in barangay_coordinates table. Please run create_accurate_coordinates_table.php first.</div>";
    exit;
}

// Get all markers that need coordinate updates
echo "<h2>🔍 Step 2: Analyzing Current Markers</h2>";

$markersQuery = "
    SELECT 
        m.id, 
        m.address, 
        m.lat as current_lat, 
        m.lng as current_lng,
        bc.latitude as accurate_lat,
        bc.longitude as accurate_lng,
        bc.source_url
    FROM markers m
    LEFT JOIN barangay_coordinates bc ON LOWER(TRIM(m.address)) = LOWER(TRIM(bc.barangay_name))
    WHERE m.lat IS NOT NULL AND m.lng IS NOT NULL
    ORDER BY m.id
";

$markersResult = $conn->query($markersQuery);
$markers = $markersResult->fetch_all(MYSQLI_ASSOC);

echo "<div class='info'>📋 Found " . count($markers) . " markers to analyze</div>";

// Analyze coordinate accuracy
$stats = [
    'total' => count($markers),
    'has_accurate_coords' => 0,
    'needs_correction' => 0,
    'no_match_found' => 0,
    'already_accurate' => 0,
    'updated' => 0,
    'errors' => 0
];

echo "<table>
    <tr><th>Marker ID</th><th>Address</th><th>Current Coordinates</th><th>Accurate Coordinates</th><th>Status</th><th>Action</th></tr>";

foreach ($markers as $marker) {
    $currentLat = floatval($marker['current_lat']);
    $currentLng = floatval($marker['current_lng']);
    $accurateLat = floatval($marker['accurate_lat'] ?? 0);
    $accurateLng = floatval($marker['accurate_lng'] ?? 0);
    
    $status = '';
    $action = '';
    $needsUpdate = false;
    
    if ($accurateLat != 0 && $accurateLng != 0) {
        $stats['has_accurate_coords']++;
        
        // Check if coordinates are significantly different (more than 0.001 degrees ≈ 100m)
        $latDiff = abs($currentLat - $accurateLat);
        $lngDiff = abs($currentLng - $accurateLng);
        
        if ($latDiff > 0.001 || $lngDiff > 0.001) {
            $stats['needs_correction']++;
            $status = "<span style='color: orange;'>⚠️ Needs Correction</span>";
            $action = "<button onclick='updateMarker({$marker['id']}, {$accurateLat}, {$accurateLng})'>Update</button>";
            $needsUpdate = true;
        } else {
            $stats['already_accurate']++;
            $status = "<span style='color: green;'>✅ Already Accurate</span>";
            $action = "No action needed";
        }
    } else {
        $stats['no_match_found']++;
        $status = "<span style='color: red;'>❌ No Match Found</span>";
        $action = "Manual review needed";
    }
    
    echo "<tr>
        <td>{$marker['id']}</td>
        <td>{$marker['address']}</td>
        <td class='coordinate'>{$currentLat}, {$currentLng}</td>
        <td class='coordinate'>" . ($accurateLat != 0 ? "{$accurateLat}, {$accurateLng}" : "N/A") . "</td>
        <td>{$status}</td>
        <td>{$action}</td>
    </tr>";
}

echo "</table>";

// Summary statistics
echo "<h2>📈 Step 3: Accuracy Summary</h2>";
echo "<div class='info'>
    <strong>Total Markers:</strong> {$stats['total']}<br>
    <strong>Have Accurate Coordinates:</strong> {$stats['has_accurate_coords']}<br>
    <strong>Need Correction:</strong> {$stats['needs_correction']}<br>
    <strong>Already Accurate:</strong> {$stats['already_accurate']}<br>
    <strong>No Match Found:</strong> {$stats['no_match_found']}<br>
    <strong>Accuracy Rate:</strong> " . round(($stats['has_accurate_coords'] / $stats['total']) * 100, 2) . "%
</div>";

// Batch update option
if ($stats['needs_correction'] > 0) {
    echo "<h2>🔄 Step 4: Batch Update Option</h2>";
    echo "<div class='warning'>
        <strong>⚠️ Warning:</strong> This will update {$stats['needs_correction']} markers with accurate coordinates.
    </div>";
    
    if (isset($_POST['batch_update'])) {
        echo "<h3>🔄 Performing Batch Update...</h3>";
        
        foreach ($markers as $marker) {
            $accurateLat = floatval($marker['accurate_lat'] ?? 0);
            $accurateLng = floatval($marker['accurate_lng'] ?? 0);
            
            if ($accurateLat != 0 && $accurateLng != 0) {
                $currentLat = floatval($marker['current_lat']);
                $currentLng = floatval($marker['current_lng']);
                
                // Check if coordinates are significantly different
                $latDiff = abs($currentLat - $accurateLat);
                $lngDiff = abs($currentLng - $accurateLng);
                
                if ($latDiff > 0.001 || $lngDiff > 0.001) {
                    $updateQuery = "UPDATE markers SET lat = ?, lng = ? WHERE id = ?";
                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("ddi", $accurateLat, $accurateLng, $marker['id']);
                    
                    if ($stmt->execute()) {
                        $stats['updated']++;
                        echo "<div class='success'>✅ Updated marker {$marker['id']}: {$marker['address']}</div>";
                    } else {
                        $stats['errors']++;
                        echo "<div class='error'>❌ Failed to update marker {$marker['id']}: " . $stmt->error . "</div>";
                    }
                    $stmt->close();
                }
            }
        }
        
        echo "<div class='info'>
            <strong>Batch Update Complete:</strong><br>
            ✅ Successfully updated: {$stats['updated']} markers<br>
            ❌ Errors: {$stats['errors']} markers
        </div>";
    } else {
        echo "<form method='POST'>
            <button type='submit' name='batch_update' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>
                🔄 Update All Markers with Accurate Coordinates
            </button>
        </form>";
    }
}

// JavaScript for individual marker updates
echo "
<script>
function updateMarker(markerId, lat, lng) {
    if (confirm('Update marker ' + markerId + ' with coordinates ' + lat + ', ' + lng + '?')) {
        fetch('update_single_marker.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                marker_id: markerId,
                lat: lat,
                lng: lng
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Marker updated successfully!');
                location.reload();
            } else {
                alert('Error updating marker: ' + data.error);
            }
        })
        .catch(error => {
            alert('Error: ' + error);
        });
    }
}
</script>";

$conn->close();
?>

