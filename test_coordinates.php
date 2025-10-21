<?php
include 'db.php';

echo "<h2>🧪 Coordinate System Test</h2>";
echo "<p>This page tests the coordinate system and shows sample barangay locations.</p>";

// Accurate Bago City barangay coordinates
$barangayCoordinates = [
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

echo "<h3>📍 Bago City Barangay Coordinates</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
echo "<tr style='background-color: #f8f9fa;'>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Barangay</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Latitude</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Longitude</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Google Maps Link</th>";
echo "</tr>";

foreach ($barangayCoordinates as $barangay => $coords) {
    $lat = $coords[0];
    $lng = $coords[1];
    $googleMapsLink = "https://www.google.com/maps?q={$lat},{$lng}";
    
    echo "<tr>";
    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'><strong>{$barangay}</strong></td>";
    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$lat}</td>";
    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$lng}</td>";
    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'><a href='{$googleMapsLink}' target='_blank'>View on Google Maps</a></td>";
    echo "</tr>";
}

echo "</table>";

// Test coordinate matching
echo "<h3>🧪 Coordinate Matching Test</h3>";

$testAddresses = [
    'Poblacion, Bago City',
    'Near Abuanan',
    'Alianza Area',
    'Antipuluan Street',
    'Balingasag Road',
    'Bagroy Village',
    'Binubuhan District',
    'Busay Corner',
    'Calumangan Area',
    'Caridad Street',
    'Dulao Road',
    'Ilijan Village',
    'Lag-asan District',
    'Ma-ao Area',
    'Malingin Street',
    'Napoles Road',
    'Pacol Village',
    'Sagasa District',
    'Tabunan Area',
    'Taloc Street'
];

echo "<p>Testing address matching with sample addresses:</p>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
echo "<tr style='background-color: #f8f9fa;'>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Test Address</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Matched Barangay</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Coordinates</th>";
echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Status</th>";
echo "</tr>";

foreach ($testAddresses as $testAddress) {
    $matched = false;
    $matchedBarangay = '';
    $matchedCoords = [];
    
    foreach ($barangayCoordinates as $barangay => $coords) {
        if (stripos($testAddress, $barangay) !== false) {
            $matched = true;
            $matchedBarangay = $barangay;
            $matchedCoords = $coords;
            break;
        }
    }
    
    if ($matched) {
        echo "<tr style='background-color: #d4edda;'>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$testAddress}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$matchedBarangay}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$matchedCoords[0]}, {$matchedCoords[1]}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>✅ Matched</td>";
        echo "</tr>";
    } else {
        echo "<tr style='background-color: #f8d7da;'>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$testAddress}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>No Match</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>❌ No Match</td>";
        echo "</tr>";
    }
}

echo "</table>";

// Database connection test
echo "<h3>🔌 Database Connection Test</h3>";

if ($conn) {
    echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ Database Connected</h4>";
    echo "<p style='color: #155724; margin: 0;'>Successfully connected to the database.</p>";
    echo "</div>";
    
    // Test markers table
    $sql = "SELECT COUNT(*) as count FROM markers";
    $result = $conn->query($sql);
    
    if ($result) {
        $row = $result->fetch_assoc();
        $markerCount = $row['count'];
        
        echo "<p><strong>Total markers in database:</strong> {$markerCount}</p>";
        
        if ($markerCount > 0) {
            echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
            echo "<h4 style='margin-top: 0;'>Ready to Fix Markers</h4>";
            echo "<p style='margin: 0;'>Click the button below to fix all marker coordinates.</p>";
            echo "<p style='margin: 10px 0 0 0;'><a href='fix_all_marker_coordinates.php' class='btn btn-warning'>🎯 Fix All Marker Coordinates</a></p>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
            echo "<h4 style='margin-top: 0;'>No Markers Found</h4>";
            echo "<p style='margin: 0;'>No markers exist in the database to fix.</p>";
            echo "</div>";
        }
    } else {
        echo "<div style='background-color: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545;'>";
        echo "<h4 style='margin-top: 0; color: #721c24;'>❌ Database Query Error</h4>";
        echo "<p style='color: #721c24; margin: 0;'>Error querying markers table: " . $conn->error . "</p>";
        echo "</div>";
    }
    
} else {
    echo "<div style='background-color: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545;'>";
    echo "<h4 style='margin-top: 0; color: #721c24;'>❌ Database Connection Failed</h4>";
    echo "<p style='color: #721c24; margin: 0;'>Failed to connect to the database.</p>";
    echo "</div>";
}

echo "<h3>🔍 Quick Actions</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;'>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>Fix All Coordinates</h4>";
echo "<p>Automatically fix all marker coordinates</p>";
echo "<a href='fix_all_marker_coordinates.php' class='btn btn-warning'>Fix Coordinates</a>";
echo "</div>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>Check Accuracy</h4>";
echo "<p>Verify marker location accuracy</p>";
echo "<a href='check_marker_accuracy.php' class='btn btn-primary'>Check Accuracy</a>";
echo "</div>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>View Map</h4>";
echo "<p>See markers on the interactive map</p>";
echo "<a href='map.php' class='btn btn-success'>Open Map</a>";
echo "</div>";

echo "</div>";

$conn->close();
?>
