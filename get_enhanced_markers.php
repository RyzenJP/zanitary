<?php
header('Content-Type: application/json');
include 'db.php';
include 'get_accurate_coordinates.php';

try {
    // Enhanced query with accurate coordinates and water quality data integration
    $query = "
        SELECT 
            m.id,
            m.address as location_name,
            m.lat as original_latitude,
            m.lng as original_longitude,
            m.status,
            m.assigned_worker as field_worker_id,
            m.created_at,
            m.details,
            m.start_date,
            m.end_date,
            m.water_supply_survey,
            m.food_establishment_survey,
            u.username as field_worker_username,
            u.name as field_worker_fullname,
            -- Accurate coordinates from barangay_coordinates table
            bc.latitude as accurate_latitude,
            bc.longitude as accurate_longitude,
            bc.source_url as coordinate_source,
            -- Water quality data from sensor_data table
            COALESCE(sd.tds_level, 0) as tds_level,
            COALESCE(sd.turbidity, 0) as turbidity,
            COALESCE(sd.temperature, 0) as temperature,
            COALESCE(sd.ph_level, 7.0) as ph_level,
            COALESCE(sd.recorded_datetime, NULL) as water_quality_updated
        FROM markers m
        LEFT JOIN users u ON m.assigned_worker = u.id
        LEFT JOIN barangay_coordinates bc ON LOWER(TRIM(m.address)) = LOWER(TRIM(bc.barangay_name))
        LEFT JOIN (
            -- Get latest water quality readings for each marker location
            SELECT 
                location_id,
                tds_level,
                turbidity,
                temperature,
                ph_level,
                recorded_datetime,
                ROW_NUMBER() OVER (PARTITION BY location_id ORDER BY recorded_datetime DESC) as rn
            FROM sensor_data
        ) sd ON m.id = sd.location_id AND sd.rn = 1
        WHERE m.lat IS NOT NULL 
        AND m.lng IS NOT NULL 
        AND m.lat != 0 
        AND m.lng != 0
        ORDER BY m.created_at DESC
    ";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $markers = [];
    $accuracy_stats = [
        'total' => 0,
        'accurate_coordinates' => 0,
        'fallback_coordinates' => 0,
        'coordinate_corrections' => 0
    ];
    
    while ($row = $result->fetch_assoc()) {
        $accuracy_stats['total']++;
        
        // Determine which coordinates to use - prioritize accurate coordinates
        $useAccurate = false;
        $lat = floatval($row['original_latitude']);
        $lng = floatval($row['original_longitude']);
        $coordinate_source = 'original';
        $coordinates_corrected = false;
        
        // If we have accurate coordinates from barangay_coordinates table, use them
        if (!empty($row['accurate_latitude']) && !empty($row['accurate_longitude'])) {
            $accurateLat = floatval($row['accurate_latitude']);
            $accurateLng = floatval($row['accurate_longitude']);
            
            // Check if coordinates are significantly different (more than 0.001 degrees ≈ 100m)
            $latDiff = abs($lat - $accurateLat);
            $lngDiff = abs($lng - $accurateLng);
            
            if ($latDiff > 0.001 || $lngDiff > 0.001) {
                $lat = $accurateLat;
                $lng = $accurateLng;
                $useAccurate = true;
                $coordinate_source = 'barangay_coordinates';
                $coordinates_corrected = true;
                $accuracy_stats['accurate_coordinates']++;
                $accuracy_stats['coordinate_corrections']++;
            } else {
                $accuracy_stats['accurate_coordinates']++;
            }
        } else {
            // Try to get accurate coordinates using the getAccurateCoordinates function
            $accurateCoords = getAccurateCoordinates($row['location_name']);
            if ($accurateCoords && 
                ($accurateCoords['lat'] != 10.5376 || $accurateCoords['lng'] != 122.8380)) { // Not default city center
                $lat = $accurateCoords['lat'];
                $lng = $accurateCoords['lng'];
                $useAccurate = true;
                $coordinate_source = 'accurate_lookup';
                $coordinates_corrected = true;
                $accuracy_stats['coordinate_corrections']++;
            } else {
                $accuracy_stats['fallback_coordinates']++;
            }
        }
        
        if ($lat != 0 && $lng != 0) {
            // Determine water quality status
            $waterStatus = determineWaterQualityStatus($row['tds_level'], $row['turbidity']);
            
            $markers[] = [
                'id' => $row['id'],
                'task_name' => $row['details'] ?: 'Location Survey',
                'location_name' => $row['location_name'],
                'lat' => $lat,
                'lng' => $lng,
                'status' => $row['status'],
                'field_worker_id' => $row['field_worker_id'],
                'field_worker_username' => $row['field_worker_username'],
                'field_worker_fullname' => $row['field_worker_fullname'],
                'created_at' => $row['created_at'],
                'details' => $row['details'],
                'start_date' => $row['start_date'],
                'end_date' => $row['end_date'],
                'water_supply_survey' => $row['water_supply_survey'],
                'food_establishment_survey' => $row['food_establishment_survey'],
                'water_status' => $waterStatus['status'],
                'water_quality_data' => [
                    'tds_level' => $row['tds_level'],
                    'turbidity' => $row['turbidity'],
                    'temperature' => $row['temperature'],
                    'ph_level' => $row['ph_level'],
                    'last_updated' => $row['water_quality_updated']
                ],
                
                // Accuracy enhancement data
                'coordinate_accuracy' => [
                    'source' => $coordinate_source,
                    'accurate_coordinates_used' => $useAccurate,
                    'coordinates_corrected' => $coordinates_corrected,
                    'original_lat' => floatval($row['original_latitude']),
                    'original_lng' => floatval($row['original_longitude']),
                    'accuracy_level' => $useAccurate ? 'high' : 'medium',
                    'source_url' => $row['coordinate_source'] ?? null
                ]
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'markers' => $markers,
        'total' => count($markers),
        'timestamp' => date('Y-m-d H:i:s'),
        'accuracy_stats' => $accuracy_stats,
        'accuracy_summary' => [
            'percentage_accurate' => $accuracy_stats['total'] > 0 ? 
                round(($accuracy_stats['accurate_coordinates'] / $accuracy_stats['total']) * 100, 2) : 0,
            'coordinate_corrections_made' => $accuracy_stats['coordinate_corrections'],
            'fallback_coordinates_used' => $accuracy_stats['fallback_coordinates']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'markers' => []
    ]);
}

// Function to determine water quality status based on sensor readings
function determineWaterQualityStatus($tds, $turbidity) {
    // TDS thresholds (mg/L)
    $tds_excellent = 300;  // 0-300: Excellent
    $tds_good = 600;       // 301-600: Good
    $tds_fair = 900;       // 601-900: Fair
    $tds_poor = 1200;      // 901-1200: Poor
    $tds_unsafe = 1200;    // >1200: Unsafe
    
    // Turbidity thresholds (NTU)
    $turbidity_excellent = 1;   // 0-1: Excellent
    $turbidity_good = 5;        // 1.1-5: Good
    $turbidity_fair = 10;       // 5.1-10: Fair
    $turbidity_poor = 25;       // 10.1-25: Poor
    $turbidity_unsafe = 25;     // >25: Unsafe
    
    // If no water quality data available
    if ($tds == 0 && $turbidity == 0) {
        return [
            'status' => 'unknown',
            'color' => 'gray',
            'description' => 'No water quality data available'
        ];
    }
    
    // Determine status based on worst reading
    $status = 'safe';
    $color = 'green';
    $description = 'Water quality is within acceptable limits';
    
    if ($tds > $tds_unsafe || $turbidity > $turbidity_unsafe) {
        $status = 'unsafe';
        $color = 'red';
        $description = 'Water quality is unsafe - immediate action required';
    } elseif ($tds > $tds_poor || $turbidity > $turbidity_poor) {
        $status = 'warning';
        $color = 'orange';
        $description = 'Water quality requires attention';
    } elseif ($tds > $tds_fair || $turbidity > $turbidity_fair) {
        $status = 'fair';
        $color = 'yellow';
        $description = 'Water quality is fair';
    } elseif ($tds > $tds_good || $turbidity > $turbidity_good) {
        $status = 'good';
        $color = 'blue';
        $description = 'Water quality is good';
    } else {
        $status = 'safe';
        $color = 'green';
        $description = 'Water quality is excellent';
    }
    
    return [
        'status' => $status,
        'color' => $color,
        'description' => $description,
        'tds_level' => $tds,
        'turbidity_level' => $turbidity
    ];
}

$conn->close();
?>

