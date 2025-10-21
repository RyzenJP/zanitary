<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if (!isset($_POST['client_id']) || !isset($_POST['name']) || !isset($_POST['email'])) {
    echo json_encode(['success' => false, 'message' => 'Required fields missing']);
    exit();
}

$clientId = intval($_POST['client_id']);
$name = trim($_POST['name']);
$email = trim($_POST['email']);
$contactNumber = trim($_POST['contact_number']);
$status = $_POST['status'];

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit();
}

// Check if email already exists for another client
$stmt = $conn->prepare("SELECT client_id FROM clients WHERE email = ? AND client_id != ?");
$stmt->bind_param("si", $email, $clientId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already exists for another client']);
    exit();
}

// Update client
$stmt = $conn->prepare("UPDATE clients SET name = ?, email = ?, contact_number = ?, status = ? WHERE client_id = ?");
$stmt->bind_param("ssssi", $name, $email, $contactNumber, $status, $clientId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Client updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update client: ' . $stmt->error]);
}

$stmt->close();
?>
