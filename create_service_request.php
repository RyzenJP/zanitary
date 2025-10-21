<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid form submission']);
        exit();
    }

    try {
        $client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
        $service_type = htmlspecialchars(trim($_POST['service_type'] ?? ''));
        $location_id = ($_POST['location_id'] === 'other') ? null : filter_input(INPUT_POST, 'location_id', FILTER_VALIDATE_INT);
        $purok = htmlspecialchars(trim($_POST['purok'] ?? ''));
        $street = htmlspecialchars(trim($_POST['street'] ?? ''));
        $landmark = htmlspecialchars(trim($_POST['landmark'] ?? ''));
        $description = htmlspecialchars(trim($_POST['description'] ?? ''));
        $preferred_date = htmlspecialchars(trim($_POST['preferred_date'] ?? ''));
        $preferred_time = htmlspecialchars(trim($_POST['preferred_time'] ?? ''));
        $urgency_level = htmlspecialchars(trim($_POST['urgency_level'] ?? 'medium'));
        $contact_number = htmlspecialchars(trim($_POST['contact_number'] ?? ''));

        // Validate required fields
        if (!$client_id || empty($service_type) || empty($description) || empty($preferred_date) || empty($preferred_time) || empty($contact_number)) {
            throw new Exception("All required fields must be filled");
        }

        // Validate phone number
        if (!preg_match('/^09[0-9]{9}$/', $contact_number)) {
            throw new Exception("Please enter a valid 11-digit Philippine mobile number starting with 09");
        }

        // Validate date is a weekday
        $date = new DateTime($preferred_date);
        $dayOfWeek = $date->format('w');
        if ($dayOfWeek == 0 || $dayOfWeek == 6) {
            throw new Exception("Please select a weekday (Monday-Friday)");
        }

        $stmt = $conn->prepare("INSERT INTO service_requests 
                              (client_id, service_type, location_id, purok, street, landmark, description, preferred_date, preferred_time, urgency_level, contact_number, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isissssssss", $client_id, $service_type, $location_id, $purok, $street, $landmark, $description, $preferred_date, $preferred_time, $urgency_level, $contact_number);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Service request created successfully']);
        } else {
            throw new Exception("Failed to create service request: " . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>