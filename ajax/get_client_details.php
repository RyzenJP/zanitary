<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if (!isset($_GET['client_id'])) {
    echo json_encode(['success' => false, 'message' => 'Client ID is required']);
    exit();
}

$clientId = intval($_GET['client_id']);

// Get client details with barangay information
$stmt = $conn->prepare("SELECT c.*, b.brgy_name FROM clients c LEFT JOIN barangays b ON c.barangay_id = b.barangay_id WHERE c.client_id = ?");
$stmt->bind_param("i", $clientId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Client not found']);
    exit();
}

$client = $result->fetch_assoc();

// Format address
$address_parts = [];
if (!empty($client['brgy_name'])) {
    $address_parts[] = 'Barangay ' . $client['brgy_name'];
}
if (!empty($client['purok'])) {
    $address_parts[] = $client['purok'];
}
$client['formatted_address'] = !empty($address_parts) ? implode(', ', $address_parts) : 'Not specified';

// Get appointment count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE client_id = ?");
$stmt->bind_param("i", $clientId);
$stmt->execute();
$appointmentResult = $stmt->get_result();
$appointmentCount = $appointmentResult->fetch_assoc()['count'];

// Get service request count (assuming you have a service_requests table)
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM service_requests WHERE client_id = ?");
$stmt->bind_param("i", $clientId);
$stmt->execute();
$serviceResult = $stmt->get_result();
$serviceCount = $serviceResult->fetch_assoc()['count'];

// Get concern count (using client_concerns table)
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM client_concerns WHERE client_id = ?");
$stmt->bind_param("i", $clientId);
$stmt->execute();
$concernResult = $stmt->get_result();
$concernCount = $concernResult->fetch_assoc()['count'];

// Add counts to client data
$client['appointment_count'] = $appointmentCount;
$client['service_request_count'] = $serviceCount;
$client['concern_count'] = $concernCount;

echo json_encode([
    'success' => true,
    'client' => $client
]);

$stmt->close();
?>