<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Access denied']));
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
}

// Validate input
$required_fields = ['concern_id', 'status'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field])) {
        http_response_code(400);
        die(json_encode(['success' => false, 'message' => "Missing required field: $field"]));
    }
}

$concernId = intval($_POST['concern_id']);
$status = $_POST['status'];
$urgency = $_POST['urgency'] ?? 'medium';
$adminNotes = $_POST['admin_notes'] ?? '';
$resolutionNotes = $_POST['resolution_notes'] ?? '';
$notifyClient = isset($_POST['notify_client']) ? 1 : 0;

// Validate status
$allowedStatuses = ['pending', 'in_progress', 'resolved', 'rejected'];
if (!in_array($status, $allowedStatuses)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Invalid status value']));
}

// Validate urgency
$allowedUrgencies = ['low', 'medium', 'high', 'critical'];
if (!in_array($urgency, $allowedUrgencies)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Invalid urgency value']));
}

// Get client ID and details for this concern
$clientIdQuery = "SELECT cc.client_id, c.name as client_name, cc.concern_type 
                  FROM client_concerns cc 
                  JOIN clients c ON cc.client_id = c.client_id 
                  WHERE cc.id = ?";
$stmt = $conn->prepare($clientIdQuery);
$stmt->bind_param("i", $concernId);
$stmt->execute();
$result = $stmt->get_result();
$concernData = $result->fetch_assoc();
$stmt->close();

if (!$concernData) {
    http_response_code(404);
    die(json_encode(['success' => false, 'message' => 'Concern not found']));
}

$clientId = $concernData['client_id'];
$clientName = $concernData['client_name'];
$concernType = $concernData['concern_type'];

// Update the concern with all new fields
$updateQuery = "UPDATE client_concerns SET 
                status = ?,
                urgency = ?,
                admin_notes = ?,
                resolution_notes = ?,
                updated_at = NOW()
                WHERE id = ?";
$stmt = $conn->prepare($updateQuery);
$stmt->bind_param("ssssi", $status, $urgency, $adminNotes, $resolutionNotes, $concernId);

if ($stmt->execute()) {
    // Create notification for client only if notify_client is checked
    if ($notifyClient) {
        $statusDisplay = ucwords(str_replace('_', ' ', $status));
        $message = "Your concern about '{$concernType}' has been updated to: $statusDisplay";
        
        if (!empty($resolutionNotes)) {
            $message .= "\n\nAdmin Response: " . $resolutionNotes;
        }
        
        $notifStmt = $conn->prepare("INSERT INTO notifications (client_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'concern_update', 0, NOW())");
        $notifStmt->bind_param("iss", $clientId, "Concern Status Updated", $message);
        $notifStmt->execute();
        $notifStmt->close();
    }
    
    echo json_encode(['success' => true, 'message' => 'Concern updated successfully']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update concern: ' . $conn->error]);
}

$stmt->close();
$conn->close();