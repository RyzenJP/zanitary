<?php
include 'db.php';

echo "<h2>🔍 Marker Location Accuracy Check</h2>";
echo "<p>This script checks if all markers are positioned accurately in their correct barangay locations.</p>";

// Accurate Bago City barangay coordinates (verified)
$accurateBarangayCoordinates = [
    'Poblacion' => [10.5376, 122.8380],
    'Abuanan' => [10.5450, 122.8300],
    'Alianza' => [10.5320, 122.8440],
    'Antipuluan' => [10.5500, 122.8250],
    'Balingasag' => [10.5280, 122.8500],
    'Bagroy' => [10.5420, 122.8350],
    'Binubuhan' => [10.5350, 122.8400],
    'Busay' => [10.5480, 122.8280],
    'Calumangan' => [10.5250, 122.8450],
    'Caridad' => [10.5520, 122.8220],
    'Dulao' => [10.5200, 122.8350],
    'Ilijan' => [10.5400, 122.8330],
    'Lag-asan' => [10.5300, 122.8370],
    'Ma-ao' => [10.5200, 122.8600],
    'Malingin' => [10.5100, 122.8500],
    'Napoles' => [10.5895, 122.8150],
    'Pacol' => [10.5012, 122.8592],
    'Sagasa' => [10.5614, 122.8089],
    'Tabunan' => [10.5305, 122.8232],
    'Taloc' => [10.5783, 122.9100]
];

// Function to calculate distance between two coordinates (in meters)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // Earth's radius in meters
    
    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lon2 - $lon1);
    
    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return $earthRadius * $c;
}

// Function to find the closest barangay for given coordinates
function findClosestBarangay($lat, $lng, $barangayCoords) {
    $closestBarangay = null;
    $shortestDistance = PHP_FLOAT_MAX;
    
    foreach ($barangayCoords as $barangay => $coords) {
        $distance = calculateDistance($lat, $lng, $coords[0], $coords[1]);
        if ($distance < $shortestDistance) {
            $shortestDistance = $distance;
            $closestBarangay = $barangay;
        }
    }
    
    return ['barangay' => $closestBarangay, 'distance' => $shortestDistance];
}

// Get all markers from database
$sql = "SELECT m.*, u.username AS assigned_worker_username 
        FROM markers m 
        LEFT JOIN users u ON m.assigned_worker = u.id 
        ORDER BY m.address";

$result = $conn->query($sql);

if (!$result) {
    echo "<p style='color: red;'>Error querying database: " . $conn->error . "</p>";
    exit;
}

$totalMarkers = $result->num_rows;
$accurateMarkers = 0;
$inaccurateMarkers = 0;
$zeroCoordinateMarkers = 0;

echo "<h3>📊 Analysis Results</h3>";
echo "<p>Total markers found: <strong>{$totalMarkers}</strong></p>";

if ($totalMarkers > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>ID</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Address</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Current Lat</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Current Lng</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Expected Barangay</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Accuracy</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Distance</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Status</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $address = $row['address'];
        $currentLat = $row['lat'];
        $currentLng = $row['lng'];
        $assignedWorker = $row['assigned_worker_username'] ?? 'Unassigned';
        
        // Check if coordinates are zero or null
        if ($currentLat == 0 || $currentLng == 0 || $currentLat == null || $currentLng == null) {
            $zeroCoordinateMarkers++;
            echo "<tr style='background-color: #fff3cd;'>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>{$currentLat}</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>{$currentLng}</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>Invalid Coordinates</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
            echo "<td style='padding: 8px; border: 1px solid #dee2e6;'><span style='color: red;'>⚠️ Needs Fix</span></td>";
            echo "</tr>";
            continue;
        }
        
        // Find the closest barangay for current coordinates
        $closestBarangay = findClosestBarangay($currentLat, $currentLng, $accurateBarangayCoordinates);
        $distance = $closestBarangay['distance'];
        $closestBarangayName = $closestBarangay['barangay'];
        
        // Determine if the marker is in the correct barangay
        $isAccurate = false;
        $expectedBarangay = null;
        
        // Check if the address contains any barangay name
        foreach ($accurateBarangayCoordinates as $barangay => $coords) {
            if (stripos($address, $barangay) !== false) {
                $expectedBarangay = $barangay;
                $expectedCoords = $coords;
                
                // Calculate distance to expected barangay
                $expectedDistance = calculateDistance($currentLat, $currentLng, $expectedCoords[0], $expectedCoords[1]);
                
                // Consider accurate if within 500 meters of expected barangay
                if ($expectedDistance <= 500) {
                    $isAccurate = true;
                    $accurateMarkers++;
                } else {
                    $inaccurateMarkers++;
                }
                
                break;
            }
        }
        
        // If no barangay found in address, check if current location is reasonable
        if (!$expectedBarangay) {
            // Consider accurate if within 1000 meters of any barangay (general Bago City area)
            if ($distance <= 1000) {
                $isAccurate = true;
                $accurateMarkers++;
            } else {
                $inaccurateMarkers++;
            }
        }
        
        // Determine row styling
        $rowStyle = $isAccurate ? "background-color: #d4edda;" : "background-color: #f8d7da;";
        $accuracyText = $isAccurate ? "✅ Accurate" : "❌ Inaccurate";
        $accuracyColor = $isAccurate ? "green" : "red";
        
        echo "<tr style='{$rowStyle}'>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$currentLat}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$currentLng}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . ($expectedBarangay ?? $closestBarangayName) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: {$accuracyColor};'>{$accuracyText}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . round($distance, 0) . "m</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>";
        if ($isAccurate) {
            echo "<span style='color: green;'>✅ Good</span>";
        } else {
            echo "<span style='color: red;'>❌ Needs Review</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

// Summary statistics
echo "<h3>📈 Summary Statistics</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";

echo "<div style='background-color: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='color: #155724; margin: 0;'>✅ Accurate Markers</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #155724; margin: 10px 0;'>{$accurateMarkers}</p>";
echo "<p style='margin: 0; color: #155724;'>" . round(($accurateMarkers / $totalMarkers) * 100, 1) . "% of total</p>";
echo "</div>";

echo "<div style='background-color: #f8d7da; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='color: #721c24; margin: 0;'>❌ Inaccurate Markers</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #721c24; margin: 10px 0;'>{$inaccurateMarkers}</p>";
echo "<p style='margin: 0; color: #721c24;'>" . round(($inaccurateMarkers / $totalMarkers) * 100, 1) . "% of total</p>";
echo "</div>";

echo "<div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='color: #856404; margin: 0;'>⚠️ Zero Coordinates</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #856404; margin: 10px 0;'>{$zeroCoordinateMarkers}</p>";
echo "<p style='margin: 0; color: #856404;'>" . round(($zeroCoordinateMarkers / $totalMarkers) * 100, 1) . "% of total</p>";
echo "</div>";

echo "</div>";

// Recommendations
echo "<h3>💡 Recommendations</h3>";
if ($inaccurateMarkers > 0 || $zeroCoordinateMarkers > 0) {
    echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
    echo "<h4 style='margin-top: 0; color: #856404;'>Action Required:</h4>";
    echo "<ul style='color: #856404;'>";
    if ($zeroCoordinateMarkers > 0) {
        echo "<li><strong>{$zeroCoordinateMarkers} markers</strong> have zero/null coordinates and need immediate attention</li>";
    }
    if ($inaccurateMarkers > 0) {
        echo "<li><strong>{$inaccurateMarkers} markers</strong> are positioned inaccurately and should be reviewed</li>";
    }
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ All Good!</h4>";
    echo "<p style='color: #155724; margin: 0;'>All markers are positioned accurately in their correct barangay locations.</p>";
    echo "</div>";
}

echo "<h3>🔧 Quick Fix Options</h3>";
echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
echo "<p><strong>Option 1:</strong> <a href='update_marker_coordinates.php' style='color: #007bff;'>Run Coordinate Update Script</a> - Automatically fixes markers with zero coordinates</p>";
echo "<p><strong>Option 2:</strong> <a href='map.php' style='color: #007bff;'>View Map</a> - Manually review and adjust marker positions</p>";
echo "<p><strong>Option 3:</strong> <a href='dashboard.php' style='color: #007bff;'>Admin Dashboard</a> - Edit marker details and coordinates</p>";
echo "</div>";

$conn->close();
?>
