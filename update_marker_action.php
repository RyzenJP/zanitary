<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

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

function getBarangayCoordinates($barangayName) {
    $coordinates = [
        "Abuanan" => [10.5637, 122.8582],
        "Alianza" => [10.5840, 122.8301],
        "Antipuluan" => [10.6012, 122.8273],
        "Balingasag" => [10.5730, 122.7995],
        "Bagroy" => [10.5608, 122.8712],
        "Binubuhan" => [10.5965, 122.8419],
        "Busay" => [10.5671, 122.8450],
        "Calumangan" => [10.5833, 122.8677],
        "Caridad" => [10.5549, 122.8791],
        "Dulao" => [10.5510, 122.8445],
        "Ilijan" => [10.5719, 122.8822],
        "Lag-asan" => [10.5557, 122.8308],
        "Ma-ao" => [10.5464, 122.8171],
        "Malingin" => [10.5602, 122.8227],
        "Napoles" => [10.5895, 122.8150],
        "Pacol" => [10.5400, 122.8055],
        "Poblacion" => [10.5374, 122.8329],
        "Sagasa" => [10.5614, 122.8089],
        "Tabunan" => [10.5305, 122.8232],
        "Taloc" => [10.5475, 122.8500]
    ];
    
    return isset($coordinates[$barangayName]) ? 
        ['lat' => $coordinates[$barangayName][0], 'lng' => $coordinates[$barangayName][1]] : 
        ['lat' => 10.5376, 'lng' => 122.8380]; // Default to Bago City center
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $marker_id = isset($_POST['marker_id']) ? intval($_POST['marker_id']) : 0;
    $address = sanitize($conn, 'address');
    $details = sanitize($conn, 'details');
    $status = sanitize($conn, 'status');
    $assigned_worker = isset($_POST['assigned_worker']) ? intval($_POST['assigned_worker']) : null;
    $start_date = sanitize($conn, 'start_date');
    $end_date = sanitize($conn, 'end_date');

    // Validate required fields
    if ($marker_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid marker ID']);
        exit;
    }

    if (empty($address)) {
        echo json_encode(['success' => false, 'message' => 'Address is required']);
        exit;
    }

    if (empty($status) || empty($start_date) || empty($end_date)) {
        echo json_encode(['success' => false, 'message' => 'Status, Start Date, and End Date are required']);
        exit;
    }

    // Check if marker exists
    $checkQuery = "SELECT id FROM markers WHERE id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("i", $marker_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Marker not found']);
        exit;
    }
    $checkStmt->close();

    // Check for duplicate address (excluding current marker)
    $duplicateQuery = "SELECT id FROM markers WHERE address = ? AND id != ? LIMIT 1";
    $duplicateStmt = $conn->prepare($duplicateQuery);
    $duplicateStmt->bind_param("si", $address, $marker_id);
    $duplicateStmt->execute();
    $duplicateResult = $duplicateStmt->get_result();
    
    if ($duplicateResult->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'This address already exists']);
        exit;
    }
    $duplicateStmt->close();

    // Optional: validate that the selected worker exists
    if ($assigned_worker > 0) {
        // Check in both users table (for field_worker role) and field_worker table
        $checkWorker = $conn->prepare("SELECT id FROM users WHERE id=? AND role='field_worker' AND is_active=1 LIMIT 1");
        $checkWorker->bind_param("i", $assigned_worker);
        $checkWorker->execute();
        $checkWorker->store_result();
        if ($checkWorker->num_rows === 0) {
            // Also check in field_worker table
            $checkWorker2 = $conn->prepare("SELECT field_worker_id FROM field_worker WHERE field_worker_id=? LIMIT 1");
            $checkWorker2->bind_param("i", $assigned_worker);
            $checkWorker2->execute();
            $checkWorker2->store_result();
            if ($checkWorker2->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Selected field worker does not exist.']);
                exit;
            }
            $checkWorker2->close();
        }
        $checkWorker->close();
    }
    
    // If no field worker is assigned, set to NULL
    if (empty($assigned_worker)) {
        $assigned_worker = null;
    }

    // Get coordinates for the selected barangay
    $coordinates = getBarangayCoordinates($address);
    
    // Update marker with coordinates
    $updateQuery = "
        UPDATE markers 
        SET address = ?, details = ?, status = ?, assigned_worker = ?, start_date = ?, end_date = ?, lat = ?, lng = ?
        WHERE id = ?
    ";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param(
        "sssissddi",
        $address,
        $details,
        $status,
        $assigned_worker,
        $start_date,
        $end_date,
        $coordinates['lat'],
        $coordinates['lng'],
        $marker_id
    );

    if ($updateStmt->execute()) {
        // Fetch the updated marker data
        $fetchQuery = "SELECT * FROM markers WHERE id = ?";
        $fetchStmt = $conn->prepare($fetchQuery);
        $fetchStmt->bind_param("i", $marker_id);
        $fetchStmt->execute();
        $result = $fetchStmt->get_result();
        $marker = $result->fetch_assoc();
        $fetchStmt->close();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Inspection updated successfully', 
            'marker_id' => $marker_id,
            'marker' => $marker
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update inspection: ' . $updateStmt->error]);
    }

    $updateStmt->close();
    $conn->close();
    exit;
}

// If not POST request
echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>
