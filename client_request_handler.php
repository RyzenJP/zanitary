<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['client_id'])) {
    die(json_encode(['success' => false, 'message' => 'Not logged in']));
}

// Process form data
$client_id = $_SESSION['client_id'];
$location_id = $_POST['location_id'];
$scheduled_date = $_POST['scheduled_date'];
$scheduled_time = $_POST['scheduled_time'];
$reason = $_POST['reason'];

// Insert appointment
$stmt = $conn->prepare("INSERT INTO appointments (client_id, location_id, appointment_date, appointment_time, reason, status) 
                        VALUES (?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param("iisss", $client_id, $location_id, $scheduled_date, $scheduled_time, $reason);

if ($stmt->execute()) {
    $appointment_id = $conn->insert_id;
    
    // Create admin notification
    $notification_title = "New Appointment Request";
    $notification_message = "Client #$client_id submitted a new appointment request for $scheduled_date at $scheduled_time";
    
    $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, link) 
                                 VALUES (0, ?, ?, 'appointment', 0, 'manage_appointment.php?id=$appointment_id')");
    $notif_stmt->bind_param("ss", $notification_title, $notification_message);
    $notif_stmt->execute();
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>