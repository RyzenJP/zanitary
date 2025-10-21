<?php
include('db.php');

/**
 * Get accurate coordinates for a barangay/location
 * @param string $locationName The name of the location/barangay
 * @return array Array with 'lat' and 'lng' keys, or null if not found
 */
function getAccurateCoordinates($locationName) {
    global $conn;
    
    // Clean the location name for better matching
    $cleanName = trim($locationName);
    
    // Try exact match first
    $query = "SELECT latitude, longitude FROM barangay_coordinates WHERE barangay_name = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $cleanName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return [
            'lat' => (float)$row['latitude'],
            'lng' => (float)$row['longitude']
        ];
    }
    $stmt->close();
    
    // Try partial match (case insensitive)
    $query = "SELECT latitude, longitude FROM barangay_coordinates WHERE LOWER(barangay_name) LIKE LOWER(?) LIMIT 1";
    $stmt = $conn->prepare($query);
    $searchTerm = "%" . $cleanName . "%";
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return [
            'lat' => (float)$row['latitude'],
            'lng' => (float)$row['longitude']
        ];
    }
    $stmt->close();
    
    // Default to Bago City center if no match found
    return [
        'lat' => 10.5376,
        'lng' => 122.8380
    ];
}

/**
 * Update marker coordinates with accurate data
 * @param int $markerId The marker ID to update
 * @param string $locationName The location name to get coordinates for
 * @return bool Success status
 */
function updateMarkerCoordinates($markerId, $locationName) {
    global $conn;
    
    $coords = getAccurateCoordinates($locationName);
    
    $query = "UPDATE markers SET lat = ?, lng = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ddi", $coords['lat'], $coords['lng'], $markerId);
    
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

// If called directly, return coordinates for a specific location
if (isset($_GET['location'])) {
    header('Content-Type: application/json');
    $location = $_GET['location'];
    $coords = getAccurateCoordinates($location);
    echo json_encode($coords);
    exit;
}
?>
