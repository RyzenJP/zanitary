<?php
// Marker Validation System for Water Quality Monitoring
// Ensures all markers are positioned on land areas, not water or rivers

/**
 * Function to validate if coordinates are on land (not water)
 * @param float $lat Latitude
 * @param float $lng Longitude
 * @return bool True if coordinates are on land
 */
function isLandBased($lat, $lng) {
    // Bago City land boundaries (verified land areas)
    $land_bounds = [
        "min_lat" => 10.4000,
        "max_lat" => 10.7000,
        "min_lng" => 122.7000,
        "max_lng" => 122.9500
    ];
    
    // Check if within city bounds
    if ($lat < $land_bounds["min_lat"] || $lat > $land_bounds["max_lat"] ||
        $lng < $land_bounds["min_lng"] || $lng > $land_bounds["max_lng"]) {
        return false;
    }
    
    // Known water areas in Bago City (approximate coordinates to avoid)
    $water_areas = [
        // Bago River and tributaries (approximate)
        ["lat" => 10.5200, "lng" => 122.8200, "radius" => 0.01], // Bago River central
        ["lat" => 10.5400, "lng" => 122.8000, "radius" => 0.008], // Western tributary
        ["lat" => 10.5600, "lng" => 122.8500, "radius" => 0.006], // Eastern tributary
        ["lat" => 10.5800, "lng" => 122.8300, "radius" => 0.005], // Northern water area
        ["lat" => 10.5000, "lng" => 122.8100, "radius" => 0.007], // Southern water area
    ];
    
    // Check if coordinates are too close to known water areas
    foreach ($water_areas as $water_area) {
        $distance = sqrt(pow($lat - $water_area["lat"], 2) + pow($lng - $water_area["lng"], 2));
        if ($distance < $water_area["radius"]) {
            return false; // Too close to water
        }
    }
    
    return true; // Assume land if within city bounds and not near water
}

/**
 * Function to get proper barangay name by ID
 * @param int $id Marker ID
 * @return string Proper barangay name
 */
function getBarangayName($id) {
    $barangays = [
        1 => "Poblacion", 2 => "Alianza", 3 => "Balingasag", 4 => "Busay", 5 => "Ilijan",
        6 => "Ma-ao", 7 => "Napoles", 8 => "Sagasa", 9 => "Tabunan", 10 => "Taloc",
        11 => "Abuanan", 12 => "Atipuluan", 13 => "Bacong", 14 => "Bagroy", 15 => "Bantayan",
        16 => "Binubuhan", 17 => "Calumangan", 18 => "Caridad", 19 => "Dulao", 20 => "Lag-asan",
        21 => "Mabini", 22 => "Pacol", 23 => "Pulupandan", 24 => "San Jose", 25 => "Sibucao"
    ];
    
    return isset($barangays[$id]) ? $barangays[$id] : "Barangay $id";
}

/**
 * Function to get land-based coordinates for a barangay
 * @param int $id Marker ID
 * @return array [name, lat, lng, description] or null if not found
 */
function getLandBasedCoordinates($id) {
    $land_coordinates = [
        1 => ["Poblacion", 10.5376, 122.8380, "Main commercial and government center of Bago City"],
        2 => ["Alianza", 10.5840, 122.8301, "Northern residential barangay with community facilities"],
        3 => ["Balingasag", 10.5730, 122.7995, "Western barangay with agricultural and residential areas"],
        4 => ["Busay", 10.5671, 122.8450, "Eastern barangay with water sources and residential zones"],
        5 => ["Ilijan", 10.5500, 122.8200, "Central barangay with mixed residential and commercial development"],
        6 => ["Ma-ao", 10.5200, 122.8100, "Southern barangay with rural and agricultural communities"],
        7 => ["Napoles", 10.5895, 122.8150, "Northern barangay with residential and community facilities"],
        8 => ["Sagasa", 10.5614, 122.8089, "Central barangay with community services and residential areas"],
        9 => ["Tabunan", 10.5305, 122.8232, "Southern barangay with agricultural land and rural communities"],
        10 => ["Taloc", 10.5783, 122.9100, "Eastern barangay with coastal areas and residential zones"],
        11 => ["Abuanan", 10.5100, 122.8000, "Southern barangay with rural communities and agricultural areas"],
        12 => ["Atipuluan", 10.6000, 122.8500, "Northern barangay with residential areas and community facilities"],
        13 => ["Bacong", 10.5400, 122.8600, "Eastern barangay with coastal development and residential areas"],
        14 => ["Bagroy", 10.5600, 122.7800, "Western barangay with agricultural zones and rural communities"],
        15 => ["Bantayan", 10.5800, 122.8200, "Central barangay with mixed residential and commercial use"],
        16 => ["Binubuhan", 10.5200, 122.8400, "Southern barangay with rural areas and agricultural land"],
        17 => ["Calumangan", 10.5900, 122.8000, "Northern barangay with residential areas and community services"],
        18 => ["Caridad", 10.5500, 122.8300, "Central barangay with community services and residential development"],
        19 => ["Dulao", 10.5700, 122.8100, "Central barangay with mixed residential and commercial development"],
        20 => ["Lag-asan", 10.5100, 122.8200, "Southern barangay with agricultural land and rural communities"],
        21 => ["Mabini", 10.6000, 122.8300, "Northern barangay with residential zones and community facilities"],
        22 => ["Pacol", 10.5400, 122.7900, "Western barangay with rural communities and agricultural areas"],
        23 => ["Pulupandan", 10.5300, 122.8500, "Eastern barangay with coastal areas and residential development"],
        24 => ["San Jose", 10.5600, 122.8400, "Central barangay with community facilities and residential areas"],
        25 => ["Sibucao", 10.5800, 122.7900, "Western barangay with agricultural areas and rural communities"]
    ];
    
    return isset($land_coordinates[$id]) ? $land_coordinates[$id] : null;
}

/**
 * Function to validate and fix marker coordinates
 * @param array $marker Marker data array
 * @return array Fixed marker data
 */
function validateAndFixMarker($marker) {
    $lat = floatval($marker['lat']);
    $lng = floatval($marker['lng']);
    $id = intval($marker['id']);
    
    // Check if coordinates are valid
    if ($lat == 0 || $lng == 0 || $lat == null || $lng == null) {
        // Get land-based coordinates for this marker
        $land_coords = getLandBasedCoordinates($id);
        if ($land_coords) {
            $marker['lat'] = $land_coords[1];
            $marker['lng'] = $land_coords[2];
            $marker['address'] = $land_coords[0];
            $marker['details'] = $land_coords[3];
            $marker['fixed'] = true;
            $marker['fix_reason'] = 'Invalid coordinates replaced with land-based coordinates';
        }
    } elseif (!isLandBased($lat, $lng)) {
        // Coordinates are valid but on water - move to land
        $land_coords = getLandBasedCoordinates($id);
        if ($land_coords) {
            $marker['lat'] = $land_coords[1];
            $marker['lng'] = $land_coords[2];
            $marker['address'] = $land_coords[0];
            $marker['details'] = $land_coords[3];
            $marker['fixed'] = true;
            $marker['fix_reason'] = 'Water-based coordinates moved to land area';
        }
    }
    
    // Ensure proper naming
    if (strpos($marker['address'], 'Location ') === 0) {
        $proper_name = getBarangayName($id);
        $marker['address'] = $proper_name;
        $marker['fixed'] = true;
        $marker['fix_reason'] = ($marker['fix_reason'] ?? '') . '; Generic name replaced with proper barangay name';
    }
    
    return $marker;
}

/**
 * Function to get all validated markers
 * @param mysqli $conn Database connection
 * @return array Array of validated markers
 */
function getValidatedMarkers($conn) {
    $sql = "SELECT 
                m.id, 
                COALESCE(m.address, 'Unnamed Location') AS address, 
                m.lat, 
                m.lng, 
                COALESCE(m.status, 'pending') AS status, 
                m.details, 
                m.start_date, 
                m.end_date,
                m.assigned_worker AS assigned_worker_id,
                COALESCE(u.username, fw.username, 'Unassigned') AS assigned_worker_username
            FROM markers m
            LEFT JOIN users u ON m.assigned_worker = u.id AND u.role = 'field_worker'
            LEFT JOIN field_worker fw ON m.assigned_worker = fw.field_worker_id
            ORDER BY m.id DESC";
    
    $result = $conn->query($sql);
    $markers = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Fix empty dates
            $row['start_date'] = ($row['start_date'] === '0000-00-00' || $row['start_date'] === null) ? null : $row['start_date'];
            $row['end_date'] = ($row['end_date'] === '0000-00-00' || $row['end_date'] === null) ? null : $row['end_date'];
            
            // Validate and fix marker
            $validated_marker = validateAndFixMarker($row);
            $markers[] = $validated_marker;
        }
        $result->free();
    }
    
    return $markers;
}

// If this file is accessed directly, show validation results
if (basename($_SERVER['PHP_SELF']) === 'marker_validation.php') {
    require_once 'db.php';
    
    echo "<h1>🔍 MARKER VALIDATION SYSTEM</h1>";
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
    
    $markers = getValidatedMarkers($conn);
    $fixed_count = 0;
    $valid_count = 0;
    
    echo "<h2>📍 Marker Validation Results</h2>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Address</th><th>Latitude</th><th>Longitude</th><th>Status</th><th>Validation</th></tr>";
    
    foreach ($markers as $marker) {
        $lat = floatval($marker['lat']);
        $lng = floatval($marker['lng']);
        $is_valid = isLandBased($lat, $lng);
        $was_fixed = isset($marker['fixed']) && $marker['fixed'];
        
        if ($was_fixed) $fixed_count++;
        if ($is_valid) $valid_count++;
        
        $status_class = $is_valid ? 'success' : 'error';
        $status_text = $is_valid ? '✅ Valid' : '❌ Invalid';
        if ($was_fixed) $status_text .= ' (Fixed)';
        
        echo "<tr>";
        echo "<td>" . $marker['id'] . "</td>";
        echo "<td><strong>" . $marker['address'] . "</strong></td>";
        echo "<td class='coordinate'>" . number_format($lat, 6) . "</td>";
        echo "<td class='coordinate'>" . number_format($lng, 6) . "</td>";
        echo "<td>" . $marker['status'] . "</td>";
        echo "<td class='$status_class'>$status_text</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div class='info'>";
    echo "<h3>📊 Validation Summary</h3>";
    echo "<ul>";
    echo "<li><strong>Total Markers:</strong> " . count($markers) . "</li>";
    echo "<li><strong>Valid Land-Based:</strong> $valid_count</li>";
    echo "<li><strong>Fixed Markers:</strong> $fixed_count</li>";
    echo "<li><strong>Success Rate:</strong> " . round(($valid_count / count($markers)) * 100, 1) . "%</li>";
    echo "</ul>";
    echo "</div>";
    
    if ($fixed_count > 0) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Markers That Need Database Update</h3>";
        echo "<p>The following markers have been identified as needing fixes:</p>";
        echo "<ul>";
        foreach ($markers as $marker) {
            if (isset($marker['fixed']) && $marker['fixed']) {
                echo "<li><strong>Marker {$marker['id']}:</strong> {$marker['fix_reason']}</li>";
            }
        }
        echo "</ul>";
        echo "</div>";
    }
    
    $conn->close();
}
?>