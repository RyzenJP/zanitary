<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is a field worker
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_worker') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Field worker role required.']);
    exit();
}

include '../db.php';

if (!isset($_GET['client_id']) || empty($_GET['client_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Client ID is required.']);
    exit();
}

$client_id = intval($_GET['client_id']);

try {
    // Fetch client location details including barangay and purok
    $query = "
        SELECT 
            c.client_id,
            c.name,
            c.address,
            c.purok,
            c.barangay_id,
            b.barangay_name
        FROM clients c
        LEFT JOIN barangay b ON c.barangay_id = b.barangay_id
        WHERE c.client_id = ? AND c.status = 'active'
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $client = $result->fetch_assoc();
        
        // Build full location string
        $location_parts = [];
        
        if (!empty($client['address'])) {
            $location_parts[] = $client['address'];
        }
        
        if (!empty($client['purok'])) {
            $location_parts[] = "Purok " . $client['purok'];
        }
        
        if (!empty($client['barangay_name'])) {
            $location_parts[] = "Barangay " . $client['barangay_name'];
        }
        
        $full_location = !empty($location_parts) ? implode(', ', $location_parts) : $client['address'];
        
        echo json_encode([
            'success' => true,
            'location' => $full_location,
            'address' => $client['address'] ?? '',
            'purok' => $client['purok'] ?? '',
            'barangay' => $client['barangay_name'] ?? ''
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Client not found.']);
    }
    
    $stmt->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>















