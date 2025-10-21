<?php
require_once 'includes/auth_middleware.php';
include 'db.php'; // Database connection

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

function sanitize($conn, $key)
{
    return isset($_POST[$key]) ? mysqli_real_escape_string($conn, trim($_POST[$key])) : null;
}

/**
 * Fetches accurate coordinates for a given barangay in Bago City using the Nominatim API.
 * Falls back to hardcoded coordinates if the API call fails for reliability.
 *
 * @param string $barangayName The name of the barangay.
 * @return array An associative array with 'lat' and 'lng' keys.
 */
function getCoordinatesForAddress($barangayName) {
    // Fallback coordinates in case the API fails
    $fallbackCoordinates = [
        "Poblacion" => [10.5376, 122.8380], "Abuanan" => [10.5450, 122.8300],
        "Alianza" => [10.5320, 122.8440], "Antipuluan" => [10.5500, 122.8250],
        "Balingasag" => [10.5280, 122.8500], "Bagroy" => [10.5420, 122.8350],
        "Binubuhan" => [10.5350, 122.8400], "Busay" => [10.5480, 122.8280],
        "Calumangan" => [10.5250, 122.8450], "Caridad" => [10.5520, 122.8220],
        "Dulao" => [10.5200, 122.8350], "Ilijan" => [10.5400, 122.8330],
        "Lag-asan" => [10.5300, 122.8370], "Ma-ao" => [10.5200, 122.8600],
        "Malingin" => [10.5100, 122.8500], "Napoles" => [10.5895, 122.8150],
        "Pacol" => [10.5012, 122.8592], "Sagasa" => [10.5614, 122.8089],
        "Tabunan" => [10.5305, 122.8232], "Taloc" => [10.5783, 122.9100]
    ];
    
    $defaultCoords = ['lat' => 10.5376, 'lng' => 122.8380]; // Bago City Center

    // Construct a precise query for the Nominatim API
    $query = urlencode($barangayName . ", Bago City, Philippines");
    $url = "https://nominatim.openstreetmap.org/search?q={$query}&format=json&limit=1";
    
    // Set a user agent as required by Nominatim's usage policy
    $options = [
        'http' => [
            'header' => "User-Agent: WaterSanitationSystem/1.0\r\n"
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = @file_get_contents($url, false, $context);
        
        if ($response !== false) {
            $data = json_decode($response, true);
            if (!empty($data) && isset($data[0]['lat']) && isset($data[0]['lon'])) {
                // API call successful, return precise coordinates
                return ['lat' => (float)$data[0]['lat'], 'lng' => (float)$data[0]['lon']];
            }
        }
    } catch (Exception $e) {
        // Log error for debugging but don't halt execution
        error_log("Nominatim API call failed: " . $e->getMessage());
    }
    
    // Fallback: If API fails, use the hardcoded coordinates
    if (isset($fallbackCoordinates[$barangayName])) {
        return ['lat' => $fallbackCoordinates[$barangayName][0], 'lng' => $fallbackCoordinates[$barangayName][1]];
    }
    
    // Final fallback to the city center
    return $defaultCoords;
}

// If this is an AJAX form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $address = sanitize($conn, 'address');
    $details = sanitize($conn, 'details');
    $status = sanitize($conn, 'status');
    $assigned_worker = isset($_POST['assigned_worker']) ? intval($_POST['assigned_worker']) : null;
    $start_date = sanitize($conn, 'start_date');
    $end_date = sanitize($conn, 'end_date');

    // Prevent blank address
    if (empty($address)) {
        echo json_encode(['success' => false, 'message' => 'Address is required.']);
        exit;
    }

    // Check for duplicate address
    $query = "SELECT id FROM markers WHERE address = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $address);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'This address already exists.']);
        exit;
    }
    $stmt->close();

    // Validate required fields
    if (empty($status) || empty($start_date) || empty($end_date)) {
        echo json_encode(['success' => false, 'message' => 'Status, Start Date, and End Date are required.']);
        exit;
    }
    
    // If no field worker is assigned, set to NULL
    if (empty($assigned_worker)) {
        $assigned_worker = null;
    }

    // Get accurate coordinates for the selected address
    $coordinates = getCoordinatesForAddress($address);
    
    // Insert new marker with coordinates
    $insertQuery = "
        INSERT INTO markers (address, details, status, assigned_worker, start_date, end_date, lat, lng)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param(
        "sssissdd",
        $address,
        $details,
        $status,
        $assigned_worker,
        $start_date,
        $end_date,
        $coordinates['lat'],
        $coordinates['lng']
    );

    if ($stmt->execute()) {
        $marker_id = $stmt->insert_id;
        
        // Fetch the newly created marker data with field worker information
        $fetchQuery = "SELECT m.*, u.username AS assigned_worker_username, u.name AS assigned_worker_fullname 
                      FROM markers m 
                      LEFT JOIN users u ON m.assigned_worker = u.id 
                      WHERE m.id = ?";
        $fetchStmt = $conn->prepare($fetchQuery);
        $fetchStmt->bind_param("i", $marker_id);
        $fetchStmt->execute();
        $result = $fetchStmt->get_result();
        $marker = $result->fetch_assoc();
        $fetchStmt->close();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Inspection added successfully', 
            'marker_id' => $marker_id,
            'marker' => $marker
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add inspection: ' . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}
?>