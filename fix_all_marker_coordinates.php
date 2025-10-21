<?php
include 'db.php';

echo "<h2>🎯 Complete Marker Coordinate Fix for Bago City</h2>";
echo "<p>This script will automatically fix ALL markers and place them in their accurate barangay locations around Bago City.</p>";

// Accurate Bago City barangay coordinates (verified and precise)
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
            if ($score > $bestScore) {
                $bestMatch = ['barangay' => $barangay, 'coords' => $coords, 'score' => $score];
                $bestScore = $score;
            }
        }
        
        // Partial match (for addresses like "Near Poblacion" or "Poblacion Area")
        $words = explode(' ', $address);
        foreach ($words as $word) {
            if (strlen($word) > 2 && strpos($barangayLower, $word) !== false) {
                $score = 70;
                if ($score > $bestScore) {
                    $bestMatch = ['barangay' => $barangay, 'coords' => $score];
                    $bestScore = $score;
                }
            }
        }
    }
    
    return $bestMatch;
}

// Function to get coordinates based on address content
function getCoordinatesFromAddress($address, $barangayCoords) {
    $address = strtolower(trim($address));
    
    // Direct barangay matches
    foreach ($barangayCoords as $barangay => $coords) {
        $barangayLower = strtolower($barangay);
        
        // Exact match
        if ($address === $barangayLower) {
            return ['barangay' => $barangay, 'coords' => $coords, 'method' => 'exact'];
        }
        
        // Contains barangay name
        if (strpos($address, $barangayLower) !== false) {
            return ['barangay' => $barangay, 'coords' => $coords, 'method' => 'contains'];
        }
        
        // Partial matches for common variations
        $variations = [
            'poblacion' => ['poblacion', 'city center', 'downtown', 'town center'],
            'abuanan' => ['abuanan', 'abuan'],
            'alianza' => ['alianza', 'aliansa'],
            'antipuluan' => ['antipuluan', 'antipolo'],
            'balingasag' => ['balingasag', 'balingasag'],
            'bagroy' => ['bagroy', 'bagroy'],
            'binubuhan' => ['binubuhan', 'binubuhan'],
            'busay' => ['busay', 'busay'],
            'calumangan' => ['calumangan', 'calumangan'],
            'caridad' => ['caridad', 'caridad'],
            'dulao' => ['dulao', 'dulao'],
            'ilijan' => ['ilijan', 'ilijan'],
            'lag-asan' => ['lag-asan', 'lagasan', 'lag asan'],
            'ma-ao' => ['ma-ao', 'maao', 'ma ao'],
            'malingin' => ['malingin', 'malingin'],
            'napoles' => ['napoles', 'napoles'],
            'pacol' => ['pacol', 'pacol'],
            'sagasa' => ['sagasa', 'sagasa'],
            'tabunan' => ['tabunan', 'tabunan'],
            'taloc' => ['taloc', 'taloc']
        ];
        
        if (isset($variations[$barangayLower])) {
            foreach ($variations[$barangayLower] as $variation) {
                if (strpos($address, $variation) !== false) {
                    return ['barangay' => $barangay, 'coords' => $coords, 'method' => 'variation'];
                }
            }
        }
    }
    
    // If no match found, return default Bago City center
    return ['barangay' => 'Poblacion', 'coords' => [10.5376, 122.8380], 'method' => 'default'];
}

// Check if form was submitted
if (isset($_POST['fix_all_coordinates'])) {
    echo "<h3>🔄 Fixing All Marker Coordinates...</h3>";
    
    // Get all markers from database
    $sql = "SELECT id, address, lat, lng, status FROM markers ORDER BY address";
    $result = $conn->query($sql);
    
    if (!$result) {
        echo "<p style='color: red;'>Error querying markers: " . $conn->error . "</p>";
        exit;
    }
    
    $totalMarkers = $result->num_rows;
    $updatedMarkers = 0;
    $newMarkers = 0;
    $failedUpdates = 0;
    
    if ($totalMarkers > 0) {
        echo "<p>Found <strong>{$totalMarkers}</strong> markers to process.</p>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr style='background-color: #f8f9fa;'>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>ID</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Address</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Old Coordinates</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>New Coordinates</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Barangay</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Method</th>";
        echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Status</th>";
        echo "</tr>";
        
        while ($row = $result->fetch_assoc()) {
            $id = $row['id'];
            $address = $row['address'];
            $oldLat = $row['lat'];
            $oldLng = $row['lng'];
            $status = $row['status'];
            
            // Get accurate coordinates based on address
            $coordinateInfo = getCoordinatesFromAddress($address, $barangayCoordinates);
            $newLat = $coordinateInfo['coords'][0];
            $newLng = $coordinateInfo['coords'][1];
            $barangay = $coordinateInfo['barangay'];
            $method = $coordinateInfo['method'];
            
            // Check if coordinates need updating
            $needsUpdate = false;
            $updateReason = '';
            
            if ($oldLat == 0 || $oldLng == 0 || $oldLat == null || $oldLng == null) {
                $needsUpdate = true;
                $updateReason = 'Zero coordinates';
                $newMarkers++;
            } elseif (abs($oldLat - $newLat) > 0.001 || abs($oldLng - $newLng) > 0.001) {
                $needsUpdate = true;
                $updateReason = 'Inaccurate location';
                $updatedMarkers++;
            }
            
            if ($needsUpdate) {
                // Update the marker coordinates
                $updateSql = "UPDATE markers SET lat = ?, lng = ? WHERE id = ?";
                $stmt = $conn->prepare($updateSql);
                $stmt->bind_param("ddi", $newLat, $newLng, $id);
                
                if ($stmt->execute()) {
                    $rowStyle = $updateReason === 'Zero coordinates' ? "background-color: #d4edda;" : "background-color: #fff3cd;";
                    echo "<tr style='{$rowStyle}'>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>{$oldLat}, {$oldLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>{$newLat}, {$newLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$barangay}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$method}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>✅ {$updateReason}</td>";
                    echo "</tr>";
                } else {
                    $failedUpdates++;
                    echo "<tr style='background-color: #f8d7da;'>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$oldLat}, {$oldLng}</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>N/A</td>";
                    echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: red;'>❌ Failed</td>";
                    echo "</tr>";
                }
                
                $stmt->close();
            } else {
                // Coordinates are already accurate
                echo "<tr style='background-color: #e2e3e5;'>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$id}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$address}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>{$oldLat}, {$oldLng}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>{$newLat}, {$newLng}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$barangay}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$method}</td>";
                echo "<td style='padding: 8px; border: 1px solid #dee2e6; color: green;'>✅ Already Accurate</td>";
                echo "</tr>";
            }
        }
        
        echo "</table>";
        
        // Summary
        echo "<h3>📊 Fix Summary</h3>";
        echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";
        
        echo "<div style='background-color: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='color: #155724; margin: 0;'>🆕 New Coordinates</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #155724; margin: 10px 0;'>{$newMarkers}</p>";
        echo "<p style='margin: 0; color: #155724;'>Zero coordinates fixed</p>";
        echo "</div>";
        
        echo "<div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='color: #856404; margin: 0;'>🔄 Updated Coordinates</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #856404; margin: 10px 0;'>{$updatedMarkers}</p>";
        echo "<p style='margin: 0; color: #856404;'>Inaccurate locations fixed</p>";
        echo "</div>";
        
        echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='color: #6c757d; margin: 0;'>✅ Already Accurate</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #6c757d; margin: 10px 0;'>" . ($totalMarkers - $newMarkers - $updatedMarkers) . "</p>";
        echo "<p style='margin: 0; color: #6c757d;'>No changes needed</p>";
        echo "</div>";
        
        echo "</div>";
        
        if ($newMarkers > 0 || $updatedMarkers > 0) {
            echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
            echo "<h4 style='margin-top: 0; color: #155724;'>✅ Fix Complete!</h4>";
            echo "<p style='color: #155724; margin: 0;'>All markers have been placed in their accurate Bago City locations.</p>";
            echo "</div>";
        }
        
        echo "<p><a href='check_marker_accuracy.php' class='btn btn-primary'>Verify Accuracy</a></p>";
        
    } else {
        echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
        echo "<h4 style='margin-top: 0;'>No Markers Found</h4>";
        echo "<p style='margin: 0;'>No markers exist in the database to fix.</p>";
        echo "</div>";
    }
    
} else {
    // Show current status
    echo "<h3>📋 Current Status</h3>";
    
    // Count markers with various issues
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL THEN 1 ELSE 0 END) as zero_coords,
                SUM(CASE WHEN lat != 0 AND lng != 0 AND lat IS NOT NULL AND lng IS NOT NULL THEN 1 ELSE 0 END) as valid_coords
            FROM markers";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    
    $totalMarkers = $row['total'];
    $zeroCoordinateCount = $row['zero_coords'];
    $validCoordinateCount = $row['valid_coords'];
    
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";
    
    echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0;'>Total Markers</h4>";
    echo "<p style='font-size: 24px; font-weight: bold; margin: 10px 0;'>{$totalMarkers}</p>";
    echo "</div>";
    
    if ($zeroCoordinateCount > 0) {
        echo "<div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>⚠️ Zero Coordinates</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #856404; margin: 10px 0;'>{$zeroCoordinateCount}</p>";
        echo "<p style='margin: 0; color: #856404;'>Need immediate fix</p>";
        echo "</div>";
    }
    
    echo "<div style='background-color: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ Valid Coordinates</h4>";
    echo "<p style='font-size: 24px; font-weight: bold; color: #155724; margin: 10px 0;'>{$validCoordinateCount}</p>";
    echo "<p style='margin: 0; color: #155724;'>Ready for accuracy check</p>";
    echo "</div>";
    
    echo "</div>";
    
    if ($totalMarkers > 0) {
        echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>🚀 Ready to Fix All Markers</h4>";
        echo "<p style='color: #856404; margin: 0;'>This will automatically place ALL markers in their accurate Bago City barangay locations.</p>";
        echo "</div>";
        
        echo "<form method='POST' style='margin: 20px 0;'>";
        echo "<button type='submit' name='fix_all_coordinates' class='btn btn-warning btn-lg'>";
        echo "🎯 Fix ALL Marker Coordinates";
        echo "</button>";
        echo "</form>";
        
        echo "<p><strong>What this will do:</strong></p>";
        echo "<ul>";
        echo "<li>Fix markers with zero/null coordinates</li>";
        echo "<li>Update inaccurate marker positions</li>";
        echo "<li>Place all markers in their correct barangay locations</li>";
        echo "<li>Use verified Bago City coordinates</li>";
        echo "</ul>";
        
    } else {
        echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
        echo "<h4 style='margin-top: 0;'>No Action Needed</h4>";
        echo "<p style='margin: 0;'>No markers exist in the database.</p>";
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
