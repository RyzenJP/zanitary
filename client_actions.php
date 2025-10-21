<?php
session_start();
include('db.php');

// Check if user is logged in and is a client
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'client') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID not found']);
    exit();
}

// Check if tables exist
$check_table = $conn->query("SHOW TABLES LIKE 'appointments'");
if ($check_table->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Database tables not set up. Please contact administrator.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    
    switch ($type) {
        case 'appointment':
            handleAppointment($conn, $user_id, $_POST);
            break;
        case 'service_request':
            handleServiceRequest($conn, $user_id, $_POST);
            break;
        case 'concern':
            handleConcern($conn, $user_id, $_POST);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid request type']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

function handleAppointment($conn, $user_id, $data) {
    $appointment_date = $data['appointment_date'] ?? '';
    $appointment_time = $data['appointment_time'] ?? '';
    $purpose = $data['purpose'] ?? '';
    $barangay = $data['barangay'] ?? '';
    
    if (empty($appointment_date) || empty($appointment_time) || empty($purpose) || empty($barangay)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO appointments (client_id, appointment_date, appointment_time, purpose, barangay, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $user_id, $appointment_date, $appointment_time, $purpose, $barangay);
    
    if ($stmt->execute()) {
        $appointment_id = $stmt->insert_id;
        
        // Log communication
        logCommunication($conn, $user_id, null, 'appointment', 'created', "Appointment request submitted for $appointment_date at $appointment_time");
        
        // Create notification for admin
        createNotification($conn, 1, 'appointment', 'New Appointment Request', "Client has requested an appointment for $appointment_date at $appointment_time", $appointment_id, 'appointment');
        
        echo json_encode(['success' => true, 'message' => 'Appointment request submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error submitting appointment: ' . $stmt->error]);
    }
    $stmt->close();
}

function handleServiceRequest($conn, $user_id, $data) {
    $request_type = $data['request_type'] ?? '';
    $urgency = $data['urgency'] ?? 'medium';
    $barangay = $data['barangay'] ?? '';
    $description = $data['description'] ?? '';
    
    if (empty($request_type) || empty($barangay) || empty($description)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO service_requests (client_id, request_type, urgency, barangay, description, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $user_id, $request_type, $urgency, $barangay, $description);
    
    if ($stmt->execute()) {
        $request_id = $stmt->insert_id;
        
        // Log communication
        logCommunication($conn, $user_id, null, 'service_request', 'created', "Service request submitted: $request_type");
        
        // Create notification for admin
        createNotification($conn, 1, 'service_request', 'New Service Request', "Client has submitted a $urgency priority service request: $request_type", $request_id, 'service_request');
        
        echo json_encode(['success' => true, 'message' => 'Service request submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error submitting service request: ' . $stmt->error]);
    }
    $stmt->close();
}

function handleConcern($conn, $user_id, $data) {
    $category = $data['category'] ?? '';
    $priority = $data['priority'] ?? 'medium';
    $subject = $data['subject'] ?? '';
    $message = $data['message'] ?? '';
    
    if (empty($category) || empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO concerns (client_id, category, priority, subject, message, status) VALUES (?, ?, ?, ?, ?, 'open')");
    $stmt->bind_param("issss", $user_id, $category, $priority, $subject, $message);
    
    if ($stmt->execute()) {
        $concern_id = $stmt->insert_id;
        
        // Log communication
        logCommunication($conn, $user_id, null, 'concern', 'created', "Concern submitted: $category - $subject");
        
        // Create notification for admin
        createNotification($conn, 1, 'concern', 'New Concern/Feedback', "Client has submitted a $priority priority concern: $subject", $concern_id, 'concern');
        
        echo json_encode(['success' => true, 'message' => 'Concern submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error submitting concern: ' . $stmt->error]);
    }
    $stmt->close();
}

function logCommunication($conn, $user_id, $admin_id, $type, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO communication_log (user_id, admin_id, type, action, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $admin_id, $type, $action, $details);
    $stmt->execute();
    $stmt->close();
}

function createNotification($conn, $user_id, $type, $title, $message, $related_id, $related_type) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssis", $user_id, $type, $title, $message, $related_id, $related_type);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
?>
