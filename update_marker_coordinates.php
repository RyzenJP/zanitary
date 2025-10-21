<?php
include 'db.php';

echo "<h2>🔧 Automatic Marker Coordinate Update</h2>";
echo "<p>This script automatically fixes markers with zero/null coordinates by assigning them to their correct barangay locations.</p>";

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

// Function to find the best matching barangay for an address
function findBestBarangayMatch($address, $barangayCoords) {
    $address = strtolower(trim($address));
    $bestMatch = null;
    $bestScore = 0;
    
    foreach ($barangayCoords as $barangay => $coords) {
        $barangayLower = strtolower($barangay);
        
        // Exact match gets highest score
        if ($address === $barangayLower) {
            return ['barangay' => $barangay, 'coords' => $coords, 'score' => 100];
        }
        
        // Contains barangay name
        if (strpos($address, $barangayLower) !== false) {
            $score = 90;
            $bestMatch = ['barangay' => $barangay, 'coords' => $coords, 'score' => $score];
            $bestScore = $score;
        }
        
        // Partial match (for addresses like "Near Poblacion" or "Poblacion Area")
        $words = explode(' ', $address);
        foreach ($words as $word) {
            if (strlen($word) > 2 && strpos($barangayLower, $word) !== false) {
                $score = 70;
                if ($score > $bestScore) {
                    $bestMatch = ['barangay' => $barangay, 'coords' => $coords, 'score' => $score];
                    $bestScore = $score;
                }
            }
        }
    }
    
    return $bestMatch;
}

// Check if form was submitted
if (isset($_POST['update_coordinates'])) {
    echo "<h3>🔄 Updating Coordinates...</h3>";
    
    // Get markers with zero coordinates
    $sql = "SELECT id, address, lat, lng FROM markers WHERE lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL";
    $result = $conn->query($sql);
    
    if (!$result) {
        echo "<p style='color: red;'>Error querying markers: " . $conn->error . "</p>";
        exit;
    }
    
    $totalMarkers = $result->num_rows;
    $updatedMarkers = 0;
    $failedUpdates = 0;
    
    if ($totalMarkers > 0) {
        echo "<p>Found <strong>{$totalMarkers}</strong> markers with zero/null coordinates.</p>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr style='background-color: #f8f9fa;'>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>ID</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Address</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Old Coordinates</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>New Coordinates</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Barangay</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Status</th>";
        echo "</tr>";
        
        while ($row = $result->fetch_assoc()) {
            $id = $row['id'];
            $address = $row['address'];
            $oldLat = $row['lat'];
            $oldLng = $row['lng'];
            
            // Find best barangay match
            $match = findBestBarangayMatch($address, $barangayCoordinates);
            
            if ($match) {
                $newLat = $match['coords'][0];
                $newLng = $match['coords'][1];
                $barangay = $match['barangay'];
                
                // Update the marker coordinates
                $updateSql = "UPDATE markers SET lat = ?, lng = ? WHERE id = ?";
                $stmt = $conn->prepare($updateSql);
                $stmt->bind_param("ddi", $newLat, $newLng, $id);
                
                if ($stmt->execute()) {
                    $updatedMarkers++;
                    echo "<tr style='background-color: #d4edda;'>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>{$oldLat}, {$oldLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>{$newLat}, {$newLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$barangay}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>✅ Updated</td>";
                    echo "</tr>";
                } else {
                    $failedUpdates++;
                    echo "<tr style='background-color: #f8d7da;'>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$oldLat}, {$oldLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>❌ Failed</td>";
                    echo "</tr>";
                }
                
                $stmt->close();
            } else {
                $failedUpdates++;
                echo "<tr style='background-color: #fff3cd;'>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$oldLat}, {$oldLng}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>No Match</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: orange;'>⚠️ No Match</td>";
                echo "</tr>";
            }
        }
        
        echo "</table>";
        
        // Summary
        echo "<h3>📊 Update Summary</h3>";
        echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";
        
        echo "<div style='background-color: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='color: #155724; margin: 0;'>✅ Successfully Updated</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #155724; margin: 10px 0;'>{$updatedMarkers}</p>";
        echo "</div>";
        
        echo "<div style='background-color: #f8d7da; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='color: #721c24; margin: 0;'>❌ Failed Updates</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #721c24; margin: 10px 0;'>{$failedUpdates}</p>";
        echo "</div>";
        
        echo "</div>";
        
        if ($updatedMarkers > 0) {
            echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
            echo "<h4 style='margin-top: 0; color: #155724;'>✅ Update Complete!</h4>";
            echo "<p style='color: #155724; margin: 0;'>{$updatedMarkers} markers have been updated with accurate coordinates.</p>";
            echo "</div>";
        }
        
        echo "<p><a href='check_marker_accuracy.php' class='btn btn-primary'>Check Accuracy Again</a></p>";
        
    } else {
        echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
        echo "<h4 style='margin-top: 0; color: #155724;'>✅ No Updates Needed!</h4>";
        echo "<p style='color: #155724; margin: 0;'>All markers already have valid coordinates.</p>";
        echo "</div>";
    }
    
} else {
    // Show current status
    echo "<h3>📋 Current Status</h3>";
    
    // Count markers with zero coordinates
    $sql = "SELECT COUNT(*) as count FROM markers WHERE lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $zeroCoordinateCount = $row['count'];
    
    if ($zeroCoordinateCount > 0) {
        echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>⚠️ Action Required</h4>";
        echo "<p style='color: #856404; margin: 0;'><strong>{$zeroCoordinateCount} markers</strong> have zero/null coordinates and need to be updated.</p>";
        echo "</div>";
        
        echo "<form method='POST' style='margin: 20px 0;'>";
        echo "<button type='submit' name='update_coordinates' class='btn btn-warning btn-lg'>";
        echo "🔧 Update All Zero Coordinates";
        echo "</button>";
        echo "</form>";
        
        echo "<p><strong>Note:</strong> This will automatically assign accurate coordinates based on the barangay mentioned in the address.</p>";
        
    } else {
        echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
        echo "<h4 style='margin-top: 0; color: #155724;'>✅ All Good!</h4>";
        echo "<p style='color: #155724; margin: 0;'>All markers have valid coordinates. No updates needed.</p>";
        echo "</div>";
    }
    
    echo "<h3>🔍 Quick Actions</h3>";
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;'>";
    
    echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0;'>Check Accuracy</h4>";
    echo "<p>Verify all marker locations are accurate</p>";
    echo "<a href='check_marker_accuracy.php' class='btn btn-primary'>Check Now</a>";
    echo "</div>";
    
    echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0;'>View Map</h4>";
    echo "<p>See markers on the interactive map</p>";
    echo "<a href='map.php' class='btn btn-success'>Open Map</a>";
    echo "</div>";
    
    echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0;'>Admin Dashboard</h4>";
    echo "<p>Manage markers and coordinates</p>";
    echo "<a href='dashboard.php' class='btn btn-info'>Go to Dashboard</a>";
    echo "</div>";
    
    echo "</div>";
}

$conn->close();
?>
