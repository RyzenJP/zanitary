<?php
session_start();
require_once 'db.php'; // Your database connection file

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service_request'])) {
    
    // Get user ID from session
    $user_id = $_SESSION['user_id'] ?? 0;
    
    // Get all form data directly without validation
    $service_type = $_POST['service_type'] ?? '';
    $location_id = $_POST['location_id'] ?? '';
    $description = $_POST['description'] ?? '';
    $preferred_date = $_POST['preferred_date'] ?? '';
    $preferred_time = $_POST['preferred_time'] ?? '';
    $urgency_level = $_POST['urgency_level'] ?? 'medium';
    $contact_number = $_POST['contact_number'] ?? '';
    
    // Optional fields
    $purok = $_POST['purok'] ?? '';
    $street = $_POST['street'] ?? '';
    $landmark = $_POST['landmark'] ?? '';
    
    // Generate a unique request ID
    $request_id = 'SR' . date('YmdHis') . rand(100, 999);
    
    // Default status for new requests
    $status = 'pending';
    
    try {
        // Prepare SQL statement
        $sql = "INSERT INTO service_requests (
            request_id, user_id, service_type, location_id, 
            purok, street, landmark, description, 
            preferred_date, preferred_time, urgency_level, 
            contact_number, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        
        // Execute the statement
        $stmt->execute([
            $request_id, $user_id, $service_type, $location_id,
            $purok, $street, $landmark, $description,
            $preferred_date, $preferred_time, $urgency_level,
            $contact_number, $status
        ]);
        
        // Set success message
        $_SESSION['success'] = "Service request submitted successfully!";
        
    } catch (PDOException $e) {
        // Log error and set error message
        error_log("Database error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to submit service request. Please try again.";
    }
    
    // Redirect back to dashboard
    header("Location: client_dashboard_main.php");
    exit();
    
} else {
    // Invalid request
    header("Location: client_dashboard_main.php");
    exit();
}
?>