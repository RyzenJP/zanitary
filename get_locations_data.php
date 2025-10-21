<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

// Set CORS headers if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Query to get all locations with field worker information
    $query = "
        SELECT 
            m.id,
            COALESCE(m.name, m.address, 'Unnamed Location') as name,
            COALESCE(m.address, 'Address not specified') as address,
            m.lat,
            m.lng,
            COALESCE(m.status, 'pending') as status,
            COALESCE(m.last_updated, NOW()) as last_updated,
            COALESCE(u.name, u.username, 'Unassigned') as field_worker,
            u.username as field_worker_username
        FROM markers m
        LEFT JOIN users u ON m.field_worker_id = u.id
        WHERE m.lat IS NOT NULL 
        AND m.lng IS NOT NULL
        AND m.lat != 0 
        AND m.lng != 0
        ORDER BY m.last_updated DESC
    ";
    
    // Use PDO for database connection
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the response
    $formattedLocations = [];
    foreach ($locations as $location) {
        $formattedLocations[] = [
            'id' => (int) $location['id'],
            'name' => $location['name'],
            'address' => $location['address'],
            'lat' => (float) $location['lat'],
            'lng' => (float) $location['lng'],
            'field_worker' => $location['field_worker'],
            'field_worker_username' => $location['field_worker_username'],
            'status' => $location['status'],
            'last_updated' => $location['last_updated']
        ];
    }

    echo json_encode([
        'success' => true,
        'locations' => $formattedLocations,
        'count' => count($formattedLocations),
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    error_log("Database error in get_locations_data.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'Unable to fetch locations data',
        'debug' => defined('DEBUG_MODE') && DEBUG_MODE ? $e->getMessage() : null
    ]);
} catch (Exception $e) {
    error_log("General error in get_locations_data.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'An unexpected error occurred'
    ]);
}
?>