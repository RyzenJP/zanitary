<?php
session_start();
require_once 'db.php';

// CSRF protection
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("Security error: Invalid CSRF token");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if user is logged in and has a valid client_id
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        $_SESSION['error_message'] = "You must be logged in to submit a service request.";
        header("Location: client_dashboard_main.php"); // Redirect to login page
        exit();
    }
    
    $client_id = $_SESSION['user_id'];
    
    // Verify the client_id exists in the clients table
    $check_client_sql = "SELECT client_id FROM clients WHERE client_id = '$client_id'";
    $check_result = mysqli_query($conn, $check_client_sql);
    
    if (mysqli_num_rows($check_result) == 0) {
        $_SESSION['error_message'] = "Invalid client account. Please contact support.";
        header("Location: client_dashboard_main.php");
        exit();
    }
    
    // Get form data
    $service_type = mysqli_real_escape_string($conn, $_POST['service_type']);
    $location_id = mysqli_real_escape_string($conn, $_POST['location_id']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $preferred_date = mysqli_real_escape_string($conn, $_POST['preferred_date']);
    $preferred_time = mysqli_real_escape_string($conn, $_POST['preferred_time']);
    $urgency_level = mysqli_real_escape_string($conn, $_POST['urgency_level']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['contact_number']);
    
    // Handle optional address fields
    $purok = isset($_POST['purok']) ? mysqli_real_escape_string($conn, $_POST['purok']) : '';
    $street = isset($_POST['street']) ? mysqli_real_escape_string($conn, $_POST['street']) : '';
    $landmark = isset($_POST['landmark']) ? mysqli_real_escape_string($conn, $_POST['landmark']) : '';
    
    // Insert into database
    $sql = "INSERT INTO service_requests (client_id, service_type, location_id, purok, street, landmark, description, preferred_date, preferred_time, urgency_level, contact_number, status) 
            VALUES ('$client_id', '$service_type', '$location_id', '$purok', '$street', '$landmark', '$description', '$preferred_date', '$preferred_time', '$urgency_level', '$contact_number', 'pending')";
    
    if (mysqli_query($conn, $sql)) {
        // Success - redirect back with success message
        $_SESSION['success_message'] = "Service request submitted successfully!";
        header("Location: client_dashboard_main.php?tab=service-requests");
        exit();
    } else {
        // Error handling
        $_SESSION['error_message'] = "Error submitting request: " . mysqli_error($conn);
        header("Location: client_dashboard_main.php");
        exit();
    }
} else {
    header("Location: client_dashboard_main.php");
    exit();
}
?>