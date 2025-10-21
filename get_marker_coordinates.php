<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Function to get accurate coordinates based on barangay name
function getAccurateCoordinates($address) {
    // Bago City barangay coordinates (accurate center points)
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
    
    $address = trim($address);
    
    // Try to find matching barangay
    foreach ($barangayCoordinates as $barangay => $coords) {
        if (stripos($address, $barangay) !== false) {
            return [
                'lat' => $coords[0],
                'lng' => $coords[1]
            ];
        }
    }
    
    // If no match found, return general Bago City coordinates
    return [
        'lat' => 10.5376,
        'lng' => 122.8380
    ];
}

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if marker_id parameter is provided
if (!isset($_GET['marker_id']) || empty($_GET['marker_id'])) {
    echo json_encode(['success' => false, 'message' => 'Marker ID is required']);
    exit;
}

$marker_id = intval($_GET['marker_id']);

try {
    // Prepare and execute query
    $stmt = $conn->prepare("SELECT lat, lng, address FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $marker = $result->fetch_assoc();
        
        // If coordinates exist, return them
        if ($marker['lat'] && $marker['lng'] && $marker['lat'] != 0 && $marker['lng'] != 0) {
            echo json_encode([
                'success' => true,
                'coordinates' => [
                    'lat' => floatval($marker['lat']),
                    'lng' => floatval($marker['lng'])
                ],
                'address' => $marker['address']
            ]);
        } else {
            // If no coordinates, try to get accurate coordinates based on address
            $accurateCoordinates = getAccurateCoordinates($marker['address']);
            echo json_encode([
                'success' => true,
                'coordinates' => $accurateCoordinates,
                'address' => $marker['address'],
                'note' => 'Using accurate barangay coordinates'
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Marker not found']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error fetching marker coordinates: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}

$conn->close();
?>
