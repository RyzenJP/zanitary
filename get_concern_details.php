<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in (either client or admin)
if (!isset($_SESSION['client_id']) && (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin')) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Validate concern ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die(json_encode(['success' => false, 'message' => 'Invalid concern ID']));
}

$concernId = intval($_GET['id']);

// Determine user type and set up query accordingly
if (isset($_SESSION['client_id'])) {
    // Client access - can only see their own concerns
    $clientId = $_SESSION['client_id'];
    $sql = "SELECT cc.*, c.name as client_name, c.email as client_email, c.contact_number as client_phone,
            l.location_name, 
            DATE_FORMAT(cc.created_at, '%M %d, %Y %h:%i %p') as created_at,
            DATE_FORMAT(cc.updated_at, '%M %d, %Y %h:%i %p') as updated_at,
            DATE_FORMAT(cc.estimated_resolution_date, '%M %d, %Y') as estimated_resolution_date
            FROM client_concerns cc
            LEFT JOIN clients c ON cc.client_id = c.client_id
            LEFT JOIN location l ON cc.location_id = l.location_id
            WHERE cc.id = ? AND cc.client_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $concernId, $clientId);
} else {
    // Admin access - can see all concerns
    $sql = "SELECT cc.*, c.name as client_name, c.email as client_email, c.contact_number as client_phone,
            l.location_name, 
            DATE_FORMAT(cc.created_at, '%M %d, %Y %h:%i %p') as created_at,
            DATE_FORMAT(cc.updated_at, '%M %d, %Y %h:%i %p') as updated_at,
            DATE_FORMAT(cc.estimated_resolution_date, '%M %d, %Y') as estimated_resolution_date
            FROM client_concerns cc
            LEFT JOIN clients c ON cc.client_id = c.client_id
            LEFT JOIN location l ON cc.location_id = l.location_id
            WHERE cc.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $concernId);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die(json_encode(['success' => false, 'message' => 'Concern not found or access denied']));
}

$concern = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Sanitize output
$concern['description'] = htmlspecialchars($concern['description']);
$concern['resolution_notes'] = $concern['resolution_notes'] ? htmlspecialchars($concern['resolution_notes']) : null;
$concern['admin_notes'] = $concern['admin_notes'] ? htmlspecialchars($concern['admin_notes']) : null;
$concern['assigned_to'] = $concern['assigned_to'] ? htmlspecialchars($concern['assigned_to']) : null;
$concern['escalation_notes'] = $concern['escalation_notes'] ? htmlspecialchars($concern['escalation_notes']) : null;
$concern['contact_number'] = $concern['contact_number'] ? htmlspecialchars($concern['contact_number']) : null;

echo json_encode(['success' => true, 'concern' => $concern]);