<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

include 'db.php';

header('Content-Type: application/json');

try {
    // Test the same query that the API uses
    $query = "
        SELECT 
            l.location_id,
            l.location_name,
            l.address,
            l.latitude,
            l.longitude,
            sd.tds_level,
            sd.turbidity,
            sd.ph_level,
            sd.recorded_datetime,
            CASE 
                WHEN sd.tds_level <= 500 AND sd.turbidity <= 5.0 AND sd.ph_level BETWEEN 6.5 AND 8.5 THEN 'safe'
                WHEN sd.tds_level <= 1000 AND sd.turbidity <= 10.0 AND sd.ph_level BETWEEN 6.0 AND 9.0 THEN 'warning'
                ELSE 'unsafe'
            END as status
        FROM location l
        LEFT JOIN (
            SELECT 
                location_id,
                tds_level,
                turbidity,
                ph_level,
                recorded_datetime,
                ROW_NUMBER() OVER (PARTITION BY location_id ORDER BY recorded_datetime DESC) as rn
            FROM sensor_data
        ) sd ON l.location_id = sd.location_id AND sd.rn = 1
        WHERE l.latitude IS NOT NULL AND l.longitude IS NOT NULL
        ORDER BY l.location_name
    ";
    
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        throw new Exception("Query failed: " . mysqli_error($conn));
    }
    
    $locations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $locations[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'locations' => $locations,
        'count' => count($locations)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
